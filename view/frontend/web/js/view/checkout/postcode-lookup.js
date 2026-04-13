/**
 * Checkout: NL postcode lookup + optional manual address entry.
 */
define([
    'uiComponent',
    'ko',
    'underscore',
    'Magento_Checkout/js/action/recollect-shipping-rates',
    'Magento_Checkout/js/model/full-screen-loader',
    'uiRegistry',
    'jquery',
    'mage/translate'
], function (
    Component,
    ko,
    _,
    recollectShippingRates,
    fullScreenLoader,
    registry,
    $,
    $t
) {
    'use strict';

    var FIELDSET_PREFIX = 'checkout.steps.shipping-step.shippingAddress.shipping-address-fieldset.';

    return Component.extend({
        defaults: {
            template: 'WebSupportDesk_PostCodeApi/checkout/postcode-lookup'
        },

        isVisible: ko.observable(false),
        isManualMode: ko.observable(false),
        isLoading: ko.observable(false),
        message: ko.observable(''),
        postcodeValue: ko.observable(''),
        houseNumber: ko.observable(''),
        houseAddition: ko.observable(''),
        lookupSuccess: ko.observable(false),

        lookupUrl: '',
        regionByProvince: {},
        countryCode: 'NL',
        autoLookupTimer: null,
        lastLookupKey: '',
        activeLookupKey: '',
        _countryDebounceTimer: null,

        initialize: function () {
            this._super();
            var cfg = window.checkoutConfig.wsdPostcodeLookup || {};

            this.lookupActive = cfg.lookupActive !== false;

            // Must come from PHP: mage/url.setBaseUrl() in onepage.phtml runs async; url.build() before that yields a path
            // relative to /checkout/ → 404 and "Address lookup failed".
            this.lookupUrl = (cfg.lookupUrl || '').toString();
            this.regionByProvince = cfg.regionByProvince || {};
            this.countryCode = (cfg.countryCode || 'NL').toString().toUpperCase();

            var self = this;

            registry.async('checkoutProvider')(function (checkoutProvider) {
                self.checkoutProvider = checkoutProvider;
                self.postcodeValue((checkoutProvider.get('shippingAddress.postcode') || '').toString());
                // country_id alone is not always notified; container shippingAddress is (nested updates).
                checkoutProvider.on('shippingAddress', function () {
                    window.clearTimeout(self._countryDebounceTimer);
                    self._countryDebounceTimer = window.setTimeout(function () {
                        self.onCountryChange();
                    }, 50);
                });
                checkoutProvider.on('shippingAddress.postcode', function (value) {
                    var v = (value || '').toString();

                    if (self.isVisible() && self.postcodeValue() !== v) {
                        self.postcodeValue(v);
                    }
                    self.scheduleAutoLookup();
                });
                self.onCountryChange();
            });
            registry.async(FIELDSET_PREFIX + 'country_id')(function (countryComponent) {
                if (countryComponent && _.isFunction(countryComponent.value)) {
                    countryComponent.value.subscribe(function () {
                        self.onCountryChange();
                    });
                }
            });

            this.isManualMode.subscribe(function (manual) {
                if (manual) {
                    self.scheduleAddressFieldsDisabled(false);
                    self.message($t('You can now edit street and city yourself.'));
                } else {
                    self.message('');
                    self.scheduleAddressFieldsDisabled(self.lookupSuccess());
                    self.scheduleAutoLookup();
                }
            });
            this.postcodeValue.subscribe(function (value) {
                if (!self.isVisible() || !self.checkoutProvider) {
                    return;
                }
                self.checkoutProvider.set('shippingAddress.postcode', (value || '').toString());
                self.scheduleAutoLookup();
            });
            this.houseNumber.subscribe(function () {
                self.scheduleAutoLookup();
            });
            this.houseAddition.subscribe(function () {
                self.scheduleAutoLookup();
            });

            return this;
        },

        onCountryChange: function () {
            var country = this.getCountryId(),
                isNl = this.isNlCountry(country),
                showPanel = isNl && this.lookupActive;

            this.isVisible(showPanel);
            this.setMagentoPostcodeVisible(!showPanel);

            if (this.checkoutProvider) {
                this.postcodeValue((this.checkoutProvider.get('shippingAddress.postcode') || '').toString());
            }

            if (!isNl) {
                this.isManualMode(false);
                this.lookupSuccess(false);
                this.scheduleAddressFieldsDisabled(false);
            }
        },

        getCountryId: function () {
            var value = '',
                countryComponent;

            // Prefer the select UI: provider can lag behind right after the user picks "Nederland".
            try {
                countryComponent = registry.get(FIELDSET_PREFIX + 'country_id');
            } catch (ignore) {
                countryComponent = null;
            }

            if (countryComponent && _.isFunction(countryComponent.value)) {
                value = (countryComponent.value() || '').toString();
            }

            if (value === '' && this.checkoutProvider) {
                value = (this.checkoutProvider.get('shippingAddress.country_id') || '').toString();
            }

            return value.toString().trim().toUpperCase();
        },

        isNlCountry: function (country) {
            var normalized = (country || '').toString().trim().toUpperCase();

            return ['NL', 'NLD', 'NETHERLANDS', 'NEDERLAND'].indexOf(normalized) !== -1;
        },

        getPostcode: function () {
            if (this.isVisible()) {
                return (this.postcodeValue() || '').toString().trim();
            }

            if (!this.checkoutProvider) {
                return '';
            }

            return (this.checkoutProvider.get('shippingAddress.postcode') || '').toString().trim();
        },

        setMagentoPostcodeVisible: function (visible) {
            registry.async(FIELDSET_PREFIX + 'postcode')(function (component) {
                if (component && _.isFunction(component.visible)) {
                    component.visible(visible);
                }
            });
        },

        lookupAddress: function (options) {
            var postcode = this.getPostcode(),
                hn = (this.houseNumber() || '').toString().trim(),
                opts = options || {},
                silent = !!opts.silent,
                requestKey,
                self = this;

            if (!silent) {
                this.message('');
            }

            if (!postcode) {
                if (!silent) {
                    this.message($t('Please enter your postcode first.'));
                }
                return;
            }
            if (!hn) {
                if (!silent) {
                    this.message($t('Please enter a house number.'));
                }
                return;
            }
            if (!this.lookupUrl) {
                if (!silent) {
                    this.message($t('Address lookup is not configured.'));
                }
                return;
            }

            requestKey = this.buildLookupKey(postcode, hn, this.houseAddition());
            this.activeLookupKey = requestKey;
            this.isLoading(true);
            fullScreenLoader.startLoader();

            $.ajax({
                url: this.lookupUrl,
                type: 'GET',
                dataType: 'json',
                data: {
                    postcode: postcode,
                    house_number: hn,
                    addition: (this.houseAddition() || '').toString().trim()
                }
            }).done(function (response) {
                if (self.activeLookupKey !== requestKey) {
                    return;
                }

                if (!response || !response.success || !response.address) {
                    if (!silent) {
                        self.message($t('No address found. Check your details or enter the address manually.'));
                    }
                    self.scheduleAddressFieldsDisabled(false);
                    self.lastLookupKey = '';
                    return;
                }

                var addr = response.address,
                    streetLine0 = (addr.street || '').trim();

                if (!streetLine0 && addr.display_address) {
                    streetLine0 = self.deriveStreetFromDisplay(addr.display_address);
                }

                var streetLine1 = self.buildStreetLine2(hn, self.houseAddition());

                self.applyAddressToForm(streetLine0, streetLine1, addr.city, addr.province);
                if (response.postcode) {
                    self.postcodeValue(response.postcode);
                    self.checkoutProvider.set('shippingAddress.postcode', response.postcode);
                }
                self.lastLookupKey = self.buildLookupKey(postcode, hn, self.houseAddition());
                self.isManualMode(false);
                self.lookupSuccess(true);
                self.scheduleAddressFieldsDisabled(true);
                if (!silent) {
                    self.message($t('Address filled in. Check if it is correct.'));
                } else {
                    self.message('');
                }
                recollectShippingRates();
            }).fail(function () {
                if (self.activeLookupKey !== requestKey) {
                    return;
                }

                if (!silent) {
                    self.message($t('Address lookup failed. Please try again or enter manually.'));
                }
                self.lastLookupKey = '';
                self.scheduleAddressFieldsDisabled(false);
            }).always(function () {
                if (self.activeLookupKey === requestKey) {
                    self.isLoading(false);
                    fullScreenLoader.stopLoader();
                }
            });
        },

        scheduleAutoLookup: function () {
            var self = this,
                postcode = this.getPostcode(),
                houseNumber = (this.houseNumber() || '').toString().trim(),
                key;

            if (!this.isVisible() || this.isManualMode() || this.isLoading()) {
                return;
            }

            if (postcode.length < 6 || houseNumber === '') {
                return;
            }

            key = this.buildLookupKey(postcode, houseNumber, this.houseAddition());
            if (key === this.lastLookupKey) {
                return;
            }

            if (this.autoLookupTimer) {
                window.clearTimeout(this.autoLookupTimer);
            }

            this.autoLookupTimer = window.setTimeout(function () {
                self.lookupAddress({silent: true});
            }, 350);
        },

        buildLookupKey: function (postcode, houseNumber, addition) {
            return [
                (postcode || '').toString().replace(/\s+/g, '').toUpperCase(),
                (houseNumber || '').toString().trim(),
                (addition || '').toString().replace(/\s+/g, '').toUpperCase()
            ].join('|');
        },

        buildStreetLine2: function (hn, addition) {
            var a = (addition || '').toString().trim();

            return a ? hn + ' ' + a : hn;
        },

        /**
         * When street is missing in API, parse PDOK-style weergavenaam (same idea as PHP resolveStreetFromPdokDoc).
         */
        deriveStreetFromDisplay: function (display) {
            var first = ((display || '').split(',')[0] || '').trim();

            if (!first) {
                return '';
            }

            return first.replace(/\s+\d+[a-zA-Z]?(?:-\d+)?(?:\s+[a-zA-Z])?$/i, '').trim() || first;
        },

        applyAddressToForm: function (streetLine0, streetLine1, city, province) {
            if (!this.checkoutProvider) {
                return;
            }

            var provider = this.checkoutProvider,
                regionId = this.resolveRegionId(province),
                l0 = streetLine0 || '',
                l1 = streetLine1 || '';

            // Street is multiline (AttributeMerger): each input binds to shippingAddress.street.0, .1, …
            // Setting shippingAddress.street as an array does not update those child fields in checkout.
            provider.set('shippingAddress.street.0', l0);
            provider.set('shippingAddress.street.1', l1);
            provider.set('shippingAddress.street.2', '');
            provider.set('shippingAddress.city', city || '');

            if (regionId) {
                provider.set('shippingAddress.region_id', regionId);
                provider.set('shippingAddress.region', '');
            } else if (province) {
                provider.set('shippingAddress.region_id', '');
                provider.set('shippingAddress.region', province);
            }
        },

        resolveRegionId: function (provinceName) {
            if (!provinceName || _.isEmpty(this.regionByProvince)) {
                return null;
            }

            var key = provinceName.toLowerCase().replace(/[\s\-'"]/g, ''),
                id = this.regionByProvince[key];

            return id ? parseInt(id, 10) : null;
        },

        scheduleAddressFieldsDisabled: function (disabled) {
            var self = this;

            self.setAddressFieldsDisabled(disabled);
            window.setTimeout(function () {
                self.setAddressFieldsDisabled(disabled);
            }, 400);
        },

        setAddressFieldsDisabled: function (disabled) {
            var targets = ['street', 'city', 'region_id'];

            _.each(targets, function (name) {
                registry.async(FIELDSET_PREFIX + name)(function (component) {
                    if (!component) {
                        return;
                    }
                    if (_.isFunction(component.elems)) {
                        _.each(component.elems(), function (field) {
                            if (field && _.isFunction(field.disabled)) {
                                field.disabled(disabled);
                            }
                        });
                    } else if (_.isFunction(component.disabled)) {
                        component.disabled(disabled);
                    }
                });
            });
        }
    });
});

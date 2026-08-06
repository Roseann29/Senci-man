/**
 * OpenStreetMap Nominatim geocoding biased to Candoni, Negros Occidental, PH.
 * Uses country filter, viewbox boost, fallback queries, and optional structured search.
 */
(function (global) {
    'use strict';

    var NOMINATIM = 'https://nominatim.openstreetmap.org/search';
    /** Boost search toward southern Negros (Candoni municipality area). */
    var VIEWBOX = '122.38,9.68,122.88,9.98';
    var DELAY_MS = 1100;

    function sleep(ms) {
        return new Promise(function (resolve) {
            setTimeout(resolve, ms);
        });
    }

    function buildSearchUrl(queryString) {
        var p = new URLSearchParams();
        p.set('format', 'json');
        p.set('q', queryString);
        p.set('limit', '5');
        p.set('countrycodes', 'ph');
        p.set('viewbox', VIEWBOX);
        p.set('bounded', '0');
        p.set('addressdetails', '0');
        p.set('layer', 'address');
        return NOMINATIM + '?' + p.toString();
    }

    function buildStructuredUrl(street) {
        var p = new URLSearchParams();
        p.set('format', 'json');
        p.set('limit', '5');
        p.set('countrycodes', 'ph');
        p.set('viewbox', VIEWBOX);
        p.set('bounded', '0');
        p.set('street', street);
        p.set('city', 'Candoni');
        p.set('state', 'Negros Occidental');
        p.set('country', 'Philippines');
        p.set('layer', 'address');
        return NOMINATIM + '?' + p.toString();
    }

    /**
     * @param {string[]} queries - free-form search strings, most specific first
     * @param {string|null} [streetStructured] - optional street/purok for structured fallback
     * @returns {Promise<{lat:number, lon:number, queryUsed:string, structured?:boolean}|null>}
     */
    global.candoniNominatimGeocode = async function (queries, streetStructured) {
        var list = Array.isArray(queries) ? queries.filter(Boolean) : [];
        var seen = {};
        list = list.filter(function (q) {
            var k = q.trim();
            if (!k || seen[k]) return false;
            seen[k] = true;
            return true;
        });

        var headers = {
            'Accept-Language': 'en',
        };

        for (var i = 0; i < list.length; i++) {
            if (i > 0) {
                await sleep(DELAY_MS);
            }
            try {
                var res = await fetch(buildSearchUrl(list[i]), { headers: headers });
                if (!res.ok) {
                    continue;
                }
                var json = await res.json();
                if (json && json.length && json[0].lat != null && json[0].lon != null) {
                    return {
                        lat: parseFloat(json[0].lat),
                        lon: parseFloat(json[0].lon),
                        queryUsed: list[i],
                        structured: false,
                    };
                }
            } catch (e) {
                console.warn('Nominatim q search failed', e);
            }
        }

        var street = streetStructured && String(streetStructured).trim();
        if (street) {
            await sleep(DELAY_MS);
            try {
                var res2 = await fetch(buildStructuredUrl(street), { headers: headers });
                if (res2.ok) {
                    var json2 = await res2.json();
                    if (json2 && json2.length && json2[0].lat != null && json2[0].lon != null) {
                        return {
                            lat: parseFloat(json2[0].lat),
                            lon: parseFloat(json2[0].lon),
                            queryUsed: street + ' (structured, Candoni)',
                            structured: true,
                        };
                    }
                }
            } catch (e2) {
                console.warn('Nominatim structured search failed', e2);
            }
        }

        return null;
    };

    /**
     * Build candidate queries from register form fields (address + barangay label).
     */
    global.candoniBuildGeocodeQueries = function (addr, brgyText) {
        var a = (addr || '').trim();
        var b = (brgyText || '').trim();
        var out = [];

        var full = [a, b, 'Candoni', 'Negros Occidental', 'Philippines'].filter(Boolean).join(', ');
        if (full) {
            out.push(full);
        }
        if (a) {
            out.push([a, 'Candoni', 'Negros Occidental', 'Philippines'].join(', '));
        }
        if (b) {
            out.push(b + ', Candoni, Negros Occidental, Philippines');
            out.push(b + ', Candoni, Philippines');
        }
        out.push('Candoni, Negros Occidental, Philippines');
        out.push('Candoni, Negros Occidental, Western Visayas, Philippines');

        var seen = {};
        return out.filter(function (q) {
            q = q.trim();
            if (!q || seen[q]) return false;
            seen[q] = true;
            return true;
        });
    };
})(typeof window !== 'undefined' ? window : this);

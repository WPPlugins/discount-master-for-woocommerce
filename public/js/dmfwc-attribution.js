/**
 * Records where the visitor came from into a first-party cookie.
 *
 * Runs in the browser rather than in PHP because the landing request is the one a
 * full-page cache answers without booting WordPress. Both a first-touch and a
 * last-touch record are kept; which of the two a discount is evaluated against is
 * decided server-side, so changing that setting does not need a cache purge.
 *
 * No dependencies and no jQuery: this has to run on every page of the site,
 * including ones the theme renders without the usual script stack.
 */
( function() {
	'use strict';

	var config = window.DMFWCAttribution;

	if ( ! config || ! config.cookie ) {
		return;
	}

	var maxLength = config.maxLength || 512;
	var maxParams = config.maxParams || 20;
	var maxVisited = config.maxVisited || 20;
	var maxBytes = config.maxBytes || 3800;
	var attributionWindow = config.window || 0;

	/**
	 * Trims a captured string to the length the server is willing to store.
	 *
	 * @param {string} value The raw value.
	 * @return {string} The trimmed value.
	 */
	function clamp( value ) {
		return String( value || '' ).slice( 0, maxLength );
	}

	/**
	 * Reads and decodes the attribution cookie.
	 *
	 * @return {Object|null} The stored payload, or null when there is nothing usable.
	 */
	function readCookie() {
		var match = document.cookie.match( new RegExp( '(?:^|; )' + config.cookie + '=([^;]*)' ) );

		if ( ! match ) {
			return null;
		}

		try {
			var payload = JSON.parse( decodeURIComponent( match[ 1 ] ) );

			if ( ! payload || payload.v !== config.version ) {
				return null;
			}

			return payload;
		} catch ( error ) {
			return null;
		}
	}

	/**
	 * Writes the payload back, dropping the oldest visited paths until it fits.
	 *
	 * @param {Object} payload The payload to store.
	 * @return {void}
	 */
	function writeCookie( payload ) {
		var encoded = encodeURIComponent( JSON.stringify( payload ) );

		while ( encoded.length > maxBytes && payload.visited && payload.visited.length ) {
			payload.visited.pop();
			encoded = encodeURIComponent( JSON.stringify( payload ) );
		}

		if ( encoded.length > maxBytes ) {
			return;
		}

		var cookie = config.cookie + '=' + encoded + '; path=/; samesite=lax';

		if ( attributionWindow > 0 ) {
			cookie += '; max-age=' + attributionWindow;
		}

		if ( config.secure ) {
			cookie += '; secure';
		}

		document.cookie = cookie;
	}

	/**
	 * The path and query string of the current request.
	 *
	 * @return {string} The current URL, without the origin.
	 */
	function currentPath() {
		return clamp( window.location.pathname + window.location.search );
	}

	/**
	 * The current request's query parameters.
	 *
	 * @return {Object} Parameter name => value.
	 */
	function currentParams() {
		var params = {};
		var query = window.location.search.replace( /^\?/, '' );

		if ( '' === query ) {
			return params;
		}

		var pairs = query.split( '&' );

		for ( var i = 0; i < pairs.length && Object.keys( params ).length < maxParams; i++ ) {
			if ( '' === pairs[ i ] ) {
				continue;
			}

			var pair = pairs[ i ].split( '=' );

			try {
				var name = decodeURIComponent( pair[ 0 ] ).replace( /\+/g, ' ' );
				var value = decodeURIComponent( ( pair[ 1 ] || '' ).replace( /\+/g, ' ' ) );

				if ( '' !== name ) {
					params[ clamp( name ) ] = clamp( value );
				}
			} catch ( error ) {
				continue;
			}
		}

		return params;
	}

	/**
	 * The referring URL, but only when it points at another site.
	 *
	 * @return {string} The external referrer, or an empty string.
	 */
	function externalReferrer() {
		var referrer = document.referrer || '';

		if ( '' === referrer || 0 === referrer.indexOf( window.location.origin ) ) {
			return '';
		}

		return clamp( referrer );
	}

	/**
	 * Whether this request starts a new marketing touch: the visitor arrived from
	 * another site, followed a campaign-tagged link, or has no live record at all.
	 *
	 * A missing referrer alone is not enough. Plenty of internal navigation arrives
	 * without one - a referrer policy, an https to http hop - and treating each of those
	 * as an arrival would overwrite the campaign the visitor actually came in on.
	 *
	 * @param {Object}  params      The current query parameters.
	 * @param {string}  referrer    The external referrer, if any.
	 * @param {boolean} hasAnyTouch Whether a live record already exists.
	 * @return {boolean} Whether to record a touch.
	 */
	function isNewTouch( params, referrer, hasAnyTouch ) {
		if ( '' !== referrer || ! hasAnyTouch ) {
			return true;
		}

		var markers = config.campaignParams || [];

		for ( var i = 0; i < markers.length; i++ ) {
			if ( Object.prototype.hasOwnProperty.call( params, markers[ i ] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether a stored record is still inside the attribution window.
	 *
	 * @param {Object} record The stored record.
	 * @param {number} now    The current timestamp, in seconds.
	 * @return {boolean} Whether the record is still live.
	 */
	function isLive( record, now ) {
		if ( ! record || 'number' !== typeof record.t ) {
			return false;
		}

		if ( attributionWindow <= 0 ) {
			return true;
		}

		return record.t > now - attributionWindow;
	}

	var now = Math.floor( Date.now() / 1000 );
	var params = currentParams();
	var referrer = externalReferrer();
	var payload = readCookie() || { v: config.version, visited: [] };

	if ( ! Array.isArray( payload.visited ) ) {
		payload.visited = [];
	}

	if ( ! isLive( payload.first, now ) ) {
		delete payload.first;
	}

	if ( ! isLive( payload.last, now ) ) {
		delete payload.last;
	}

	if ( isNewTouch( params, referrer, !! payload.first ) ) {
		var touch = {
			t: now,
			url: currentPath(),
			ref: referrer,
			params: params
		};

		payload.last = touch;

		if ( ! payload.first ) {
			payload.first = touch;
		}
	}

	var path = currentPath();

	payload.visited = payload.visited.filter( function( entry ) {
		return entry && entry.p !== path && isLive( entry, now );
	} );

	payload.visited.unshift( { t: now, p: path } );
	payload.visited = payload.visited.slice( 0, maxVisited );

	writeCookie( payload );
} )();

/**
 * Digilari: schema enhancements for Yoast SEO
 *
 * Extends Yoast's schema graph with:
 * - organisation details that Yoast free cannot set (contact details, locations,
 *   area served, expertise, service catalogue);
 * - a Service entity on each service page, linked to the organisation;
 * - FAQPage markup that mirrors the FAQs shown on each service page.
 *
 * Source: live-export/yoast-schema-snippet.php in the digilari-media-lead-generation repo.
 * The FAQ answers are a copy of the visible page content. When a page's FAQs change,
 * update DIGILARI_SCHEMA_FAQS below to match.
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

/** Service pages: page ID => name, service type, parent service page ID (optional), offer (optional). */
function digilari_schema_services() {
	return array(
		18955 => array( 'name' => 'B2B Lead Generation', 'type' => 'Lead generation', 'offer' => array( 'lowPrice' => '2500', 'priceCurrency' => 'AUD' ) ),
		402   => array( 'name' => 'Inbound and Content Marketing', 'type' => 'Content marketing' ),
		19965 => array( 'name' => 'ROI Marketing', 'type' => 'Performance marketing' ),
		22251 => array( 'name' => 'Generative Engine Optimisation (GEO)', 'type' => 'Generative engine optimisation' ),
		571   => array( 'name' => 'Search Engine Optimisation (SEO)', 'type' => 'Search engine optimisation' ),
		6706  => array( 'name' => 'Website SEO Migration Support', 'type' => 'SEO website migration' ),
		19992 => array( 'name' => 'Google Ads Management', 'type' => 'Pay-per-click advertising management' ),
		6306  => array( 'name' => 'Conversion Rate Optimisation', 'type' => 'Conversion rate optimisation' ),
		4012  => array( 'name' => 'Social Media Marketing', 'type' => 'Social media marketing' ),
		36639 => array( 'name' => 'LinkedIn Advertising', 'type' => 'LinkedIn advertising management', 'parent' => 4012 ),
		36638 => array( 'name' => 'Instagram Advertising', 'type' => 'Instagram advertising management', 'parent' => 4012 ),
		36627 => array( 'name' => 'Facebook Advertising', 'type' => 'Facebook advertising management', 'parent' => 4012 ),
		16478 => array( 'name' => 'Email Marketing', 'type' => 'Email marketing' ),
	);
}

/** Visible FAQs per page ID: [ [question, answer], ... ]. */
function digilari_schema_faqs() {
	static $faqs = null;
	if ( null === $faqs ) {
		$faqs = json_decode(
			<<<'DIGILARI_SCHEMA_FAQS'
__FAQ_JSON__
DIGILARI_SCHEMA_FAQS
			,
			true
		);
		if ( ! is_array( $faqs ) ) {
			$faqs = array();
		}
	}
	return $faqs;
}

add_filter(
	'wpseo_schema_organization',
	function ( $data ) {
		$phone = '+61 1300 859 358';
		$email = 'marketing@digilari.com.au';

		$data['description']  = 'Digilari Media is an Australian digital marketing agency for B2B and industrial businesses, including commercial construction suppliers, specialist contractors, manufacturers, and mining, logistics and agricultural suppliers.';
		$data['email']        = $email;
		$data['telephone']    = $phone;
		$data['areaServed']   = array( '@type' => 'Country', 'name' => 'Australia' );
		$data['address']      = array(
			array( '@type' => 'PostalAddress', 'addressLocality' => 'Brisbane', 'addressRegion' => 'QLD', 'addressCountry' => 'AU' ),
			array( '@type' => 'PostalAddress', 'addressLocality' => 'Melbourne', 'addressRegion' => 'VIC', 'addressCountry' => 'AU' ),
		);
		$data['contactPoint'] = array(
			array(
				'@type'             => 'ContactPoint',
				'contactType'       => 'sales',
				'telephone'         => $phone,
				'email'             => $email,
				'areaServed'        => 'AU',
				'availableLanguage' => 'English',
			),
		);
		$data['knowsAbout']   = array(
			'B2B marketing',
			'Search engine optimisation',
			'Generative engine optimisation',
			'Google Ads',
			'LinkedIn advertising',
			'Meta advertising',
			'Conversion rate optimisation',
			'Email marketing',
			'Lead generation',
			'Construction industry marketing',
			'Manufacturing industry marketing',
		);

		$items = array();
		foreach ( digilari_schema_services() as $page_id => $service ) {
			$url = get_permalink( $page_id );
			if ( ! $url || 'publish' !== get_post_status( $page_id ) ) {
				continue;
			}
			$items[] = array(
				'@type'       => 'Offer',
				'itemOffered' => array(
					'@type' => 'Service',
					'@id'   => $url . '#service',
					'name'  => $service['name'],
					'url'   => $url,
				),
			);
		}
		if ( $items ) {
			$data['hasOfferCatalog'] = array(
				'@type'           => 'OfferCatalog',
				'name'            => 'Digital marketing services',
				'itemListElement' => $items,
			);
		}

		return $data;
	}
);

add_filter(
	'wpseo_schema_graph',
	function ( $graph, $context ) {
		if ( ! is_singular( 'page' ) ) {
			return $graph;
		}

		$page_id  = (int) get_queried_object_id();
		$services = digilari_schema_services();
		$faqs     = digilari_schema_faqs();
		$url      = get_permalink( $page_id );
		$page_ref = array( '@id' => $context->main_schema_id );
		$org_ref  = array( '@id' => trailingslashit( $context->site_url ) . '#organization' );

		if ( isset( $services[ $page_id ] ) ) {
			$s       = $services[ $page_id ];
			$service = array(
				'@type'            => 'Service',
				'@id'              => $url . '#service',
				'name'             => $s['name'],
				'serviceType'      => $s['type'],
				'url'              => $url,
				'provider'         => $org_ref,
				'areaServed'       => array( '@type' => 'Country', 'name' => 'Australia' ),
				'audience'         => array( '@type' => 'BusinessAudience', 'audienceType' => 'Australian B2B and industrial businesses' ),
				'mainEntityOfPage' => $page_ref,
			);
			if ( ! empty( $context->description ) ) {
				$service['description'] = $context->description;
			}
			if ( ! empty( $s['parent'] ) && get_permalink( $s['parent'] ) ) {
				$service['isRelatedTo'] = array( '@id' => get_permalink( $s['parent'] ) . '#service' );
			}
			if ( ! empty( $s['offer'] ) ) {
				$service['offers'] = array_merge( array( '@type' => 'AggregateOffer' ), $s['offer'] );
			}
			$graph[] = $service;
		}

		$key = (string) $page_id;
		if ( ! empty( $faqs[ $key ] ) ) {
			$question_refs = array();
			foreach ( array_values( $faqs[ $key ] ) as $i => $qa ) {
				$qid             = $url . '#faq-' . ( $i + 1 );
				$question_refs[] = array( '@id' => $qid );
				$graph[]         = array(
					'@type'          => 'Question',
					'@id'            => $qid,
					'position'       => $i + 1,
					'name'           => $qa[0],
					'answerCount'    => 1,
					'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $qa[1] ),
					'inLanguage'     => get_bloginfo( 'language' ),
				);
			}
			foreach ( $graph as $index => $piece ) {
				if ( isset( $piece['@id'] ) && $piece['@id'] === $context->main_schema_id ) {
					$types                       = (array) $piece['@type'];
					$types[]                     = 'FAQPage';
					$graph[ $index ]['@type']      = array_values( array_unique( $types ) );
					$graph[ $index ]['mainEntity'] = $question_refs;
				}
			}
		}

		return $graph;
	},
	11,
	2
);

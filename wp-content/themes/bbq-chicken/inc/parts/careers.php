<?php
/**
 * Careers page helpers (loaded on every request by functions.php; keep them cheap).
 */
defined( 'ABSPATH' ) || exit;

/**
 * The three head-office roles from BLT's "New Positions needed" (December 2026), as vacancy rows of the Open
 * positions section (template-parts/sections/careers/open-positions.php): its defaults, and what content
 * update 10 adds to an existing Careers page. "duties": one responsibility per line.
 */
function bbq_careers_head_office_roles() {
	$common = array(
		'lang'    => '',
		'reports' => 'Head of European Development',
		'area'    => 'Head office',
		'link'    => array( 'label' => 'View role →', 'url' => '#open-application' ),
	);
	return array(
		$common + array(
			'title'    => 'Development Manager Iberia',
			'meta'     => 'Madrid, Spain',
			'purpose'  => 'Build and convert the Iberian site pipeline, starting with dark kitchens and brick-and-mortar restaurants in Madrid and Barcelona. Lead local real estate execution for corporate openings and support franchisees with site selection and approval.',
			'duties'   => "Build a city and trade-area plan using delivery catchments, demand, competition, access, visibility, and local operating economics.\nSource sites through brokers, landlords, developers, and direct outreach. Maintain backup options for priority trade areas.\nLead commercial lease negotiations within delegated authority. Coordinate Legal review of guarantees, permitted use, fit-out periods, and landlord obligations.\nCoordinate site due diligence before commitment, including extraction, utilities, delivery access, licensing feasibility, and landlord consent.\nPrepare site approval proposals with Finance and Design & Construction, including rent, sales assumptions, estimated capex, and opening schedule.\nHand approved sites to Design & Construction and support the project through opening by resolving landlord and property issues.",
			'profile'  => 'Multi-site restaurant or food retail development experience in Spain, with a track record of taking sites from search through opening. Strong Madrid broker and landlord relationships, ideally with Barcelona experience. Professional Spanish and English required. Portugal experience preferred as the Iberian pipeline expands.',
			'measures' => 'Qualified sites in priority trade areas, approved sites converted to signed leases, variance against approved occupancy costs, and openings delivered against the Iberian plan.',
		),
		$common + array(
			'title'    => 'Design & Construction Lead',
			'meta'     => 'Madrid, Spain · Regular travel to active markets',
			'purpose'  => 'Set design and construction standards for bb.q Chicken Europe. Lead delivery of corporate builds and oversee franchisee projects at agreed approval and inspection milestones.',
			'duties'   => "Develop design standards, equipment schedules, and fit-out specifications for dark kitchens, flagship restaurants, and compact formats.\nAssess technical feasibility before lease commitment, including extraction, utilities, kitchen layout, accessibility, and landlord works.\nBuild capex benchmarks for each format. Oversee tendering, cost estimates, project schedules, and change control.\nAppoint and manage local architects, engineers, contractors, and project managers for corporate builds. Review franchisee designs and technical submissions.\nCoordinate with Operations on kitchen workflow, installation, commissioning, and opening readiness.\nManage construction handover, outstanding defects, warranties, and closeout documentation. Update standards using actual costs and lessons from completed projects.",
			'profile'  => 'Experience delivering multi-site restaurant fit-outs, including commercial kitchen design or coordination, contractor procurement, and budget control. Ability to manage projects through local professional teams across multiple markets. Professional English required. Spanish preferred.',
			'measures' => 'Final capex against approved budget, handover dates against schedule, change-order costs, and time to close defects.',
		),
		$common + array(
			'title'    => 'Franchise Development Lead',
			'meta'     => 'Madrid, Spain',
			'purpose'  => 'Recruit and assess franchise operators who have the capital and operating capability to open and run bb.q Chicken restaurants. Build the initial franchise pipeline in Spain and the UK and extend it into approved European markets.',
			'duties'   => "Define target operator profiles by market, including owners capable of opening one or two stores and experienced multi-unit operators who can build city clusters.\nSource prospects through direct outreach, referrals, industry networks, and selected recruitment partners.\nAssess operating experience, available capital, funding, management depth, and local execution capability. Coordinate financial and operational diligence with Finance and Operations.\nNegotiate proposed territories, opening schedules, and development milestones within delegated authority. Work with Legal on disclosures and agreements.\nPrepare franchise award recommendations and manage the handoff to local development and franchise operations, with a clear plan for the first site and opening.\nTrack commitments after signing and escalate missed milestones or emerging funding gaps.",
			'profile'  => 'Experience recruiting and qualifying franchise partners for a restaurant or comparable multi-site consumer brand. Demonstrated ability to assess operator funding and operating capability, negotiate development commitments, and convert signed agreements into openings. Professional English required. Spanish preferred.',
			'measures' => 'Qualified operator pipeline, time from award to first opening, openings against franchise commitments, and first-store performance reviewed with Franchise Operations.',
		),
	);
}

/**
 * Open application form: the CV field's hint (aria-describedby), which CF7 form-tags can't set.
 */
add_filter(
	'wpcf7_form_elements',
	function ( $html ) {
		$form = class_exists( 'WPCF7_ContactForm' ) ? WPCF7_ContactForm::get_current() : null;
		if ( ! $form || (int) $form->id() !== bbq_form_id( 'careers' ) ) {
			return $html;
		}
		return preg_replace_callback(
			'/<input\b[^>]*\bid="ca-cv"[^>]*>/',
			function ( $m ) {
				// CF7 itself sets aria-describedby while the field shows an error; don't add a second one.
				return false === strpos( $m[0], 'aria-describedby' ) ? str_replace( 'id="ca-cv"', 'id="ca-cv" aria-describedby="ca-cv-hint"', $m[0] ) : $m[0];
			},
			$html
		);
	}
);


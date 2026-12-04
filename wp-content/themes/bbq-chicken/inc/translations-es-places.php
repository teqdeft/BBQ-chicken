<?php
/**
 * Spanish for one place on the site where BLT's Spanish brief (30 November 2026) asks for a different translation
 * than the same English text gets everywhere else (inc/translations-es.php). Place => English (as the editor
 * typed it) => Spanish. Printed by bbq_place_text() (inc/languages.php) inside data-no-translation, so
 * TranslatePress leaves it alone; when an editor changes the English, TranslatePress translates as usual.
 */

defined( 'ABSPATH' ) || exit;

return array(
	// Header and footer menus: "ChiBBoQ" (the heading on the pages stays "ChiBBoQ y sus amigos")
	'menu'           => array(
		'ChiBBoQ and friends' => 'ChiBBoQ',
	),
	// Footer columns (the page names are "Empleo" and "Real Estate")
	'footer'         => array(
		'ChiBBoQ and friends' => 'ChiBBoQ',
		'Careers'             => 'Carreras',
		'Real estate'         => 'Real estate',
	),
	// Discover and ChiBBoQ page, ChiBBoQ section label (BLT, 4 Dec; the home page's ChiBBoQ section and the social
	// section's label stay "Para toda la familia")
	'chibboq-section' => array(
		'For the whole family' => 'ChiBBoQ y sus amigos',
	),
	// Markets section (home and Markets page), the button that opens the world map (BLT, 4 Dec)
	'markets'        => array(
		'Where is bb.q Chicken?' => 'Consulta los mercados europeos',
	),
	// Home, food section: only the four product labels the brief lists change; the rest stays as it was
	'home-food'      => array(
		'The food'                  => 'La comida',
		'Meals'                     => 'Comidas',
		'Real Crispy Tenders'       => 'Tiras de pollo',
		'Real Korean Fried Chicken' => 'Real Korean Fried Chicken (boneless)',
		'Mega Party Bucket'         => 'Mega Party Bucket',
	),
	// Menu, chicken cards
	'menu-chicken'   => array(
		'Real Korean Fried Chicken' => 'Piezas Real Korean Fried Chicken',
	),
	// Menu, button under the sauces
	'menu-sauces'    => array(
		'Order now' => 'Pedir ahora',
	),
	// Franchise, moving band (the benefit titles below it are "La cadena de suministro" and "Marketing de lanzamiento")
	'franchise-band' => array(
		'Supply chain'     => 'Cadena de Suministro',
		'Launch marketing' => 'Campañas de Marketing',
	),
	// Real estate, hero button (the form label and its button are "Propuesta de local")
	're-hero'        => array(
		'Offer your premises' => 'Envíanos tu propuesta de local',
	),
	// Real estate, "What we look for" (the cookie policy keeps its own "Technical")
	're-criteria'    => array(
		'Technical' => 'Requisitos técnicos',
	),
	// Real estate form, sidebar (the application form says "¿Cuáles son los siguientes pasos?" and "Recibirás …")
	're-form'        => array(
		'What happens next'               => '¿Qué sucede a continuación?',
		'We reply within 5 working days.' => 'Te respondemos en un plazo de 5 días laborables.',
	),

	// Left out in Spanish: the brief replaces the franchise FAQ with its six questions
	'hide'           => array(
		'franchise-faq' => array(
			'How does delivery work?',
			'What happens after I submit my application?',
			'Is this website a franchise offer?',
		),
	),
);

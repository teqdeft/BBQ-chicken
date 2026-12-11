<?php
/**
 * Section "On this page" (legal page) · ACF layout: legal_on_this_page
 */
defined( 'ABSPATH' ) || exit;
include __DIR__ . '/_shared.php';
?>
<!-- 2. Legal body -->
<?php
bbq_section( 'On this page' );
$toc_title = bbq_get( 'toc_title', 'On this page', 'Heading of the list of sections', 'text', array( 'help' => 'The list is made from the h2 headings of the page text (block editor).' ) );
$text_es   = bbq_get( 'text_es', '', 'Spanish version of the page text', 'wysiwyg', array( 'help' => 'Shown on the Spanish site instead of TranslatePress\'s translation, so the legal text reads exactly as approved. Start each numbered section with a Heading 2 (they make the list "On this page"); [cookie_declaration] prints Cookiebot\'s list of cookies. Change it together with the English page text. Empty = TranslatePress translates the page text.' ) );
$own_text  = bbq_legal_own_text( $text_es ); // inc/parts/legal.php
if ( '' !== $own_text ) {
	$legal = bbq_legal_sections( $own_text );
}
$no_tr = '' !== $own_text ? ' data-no-translation' : ''; // already in the page's language
?>
<div class="section legal">
  <?php if ( $legal['toc'] ) : ?>
  <nav class="legal-toc" aria-labelledby="toc-title">
    <p class="legal-toc__title" id="toc-title"><?php bbq_e( $toc_title ); ?></p>
    <ul class="legal-toc__list"<?php echo $no_tr; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
      <?php foreach ( $legal['toc'] as $item ) : ?>
      <li><a href="#<?php echo esc_attr( $item['id'] ); ?>"><?php bbq_e( $item['text'] ); ?></a></li>
      <?php endforeach; ?>
    </ul>
  </nav>
  <?php endif; ?>

  <div class="legal-content"<?php echo $no_tr; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
    <?php echo $legal['html']; // phpcs:ignore WordPress.Security.EscapeOutput -- the page content (the_content filters) ?>
  </div>
</div>

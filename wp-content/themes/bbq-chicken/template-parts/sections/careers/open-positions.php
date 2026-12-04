<?php
/**
 * Section "Open positions" (careers page) · ACF layout: careers_open_positions
 *
 * A vacancy with details (purpose, responsibilities, profile, success measures) opens in place: its "View role"
 * label shows and hides them, and "Apply for this role" goes to its link (the open application form below),
 * filling in the role and area there (assets/js/main.js). A vacancy without details is a plain link, as before.
 */
defined( 'ABSPATH' ) || exit;
include __DIR__ . '/_shared.php';
?>
<!-- 3. Open positions -->
<?php bbq_section( 'Open positions' ); ?>
<section class="section vacancies" aria-labelledby="vacancies-title">
  <div class="section-head">
    <span class="eyebrow"><?php bbq_text( 'vac_eyebrow', 'Open positions', 'Label' ); ?></span>
    <h2 class="h2" id="vacancies-title"><?php bbq_text( 'vac_title', 'Current vacancies', 'Heading' ); ?></h2>
  </div>
  <?php
  $vacancies = bbq_rows(
      'vacancies',
      'Vacancies (none: the "no open positions" message below is shown)',
      array(
          'title'    => array( 'text', 'Role' ),
          'lang'     => array( 'text', 'Language of the role name, if not English (e.g. es)' ),
          'meta'     => array( 'text', 'Location and contract (city first)' ),
          'link'     => array( 'link', 'Link (job page, or #open-application for the form below; with details: the "View role" text and where "Apply" goes)' ),
          'reports'  => array( 'text', 'Details: reports to (optional)' ),
          'purpose'  => array( 'textarea', 'Details: role purpose (optional; with any details the role opens in place)' ),
          'duties'   => array( 'textarea', 'Details: key responsibilities (one per line)' ),
          'profile'  => array( 'textarea', 'Details: candidate profile' ),
          'measures' => array( 'textarea', 'Details: success measures' ),
          'area'     => array( 'select', 'Area of interest to tick in the form on "Apply"', array( '' => 'None', 'Restaurant' => 'Restaurant', 'Management' => 'Management', 'Head office' => 'Head office' ) ),
      ),
      array_merge(
          array(
              array( 'title' => 'Kitchen Staff', 'lang' => '', 'meta' => 'London, United Kingdom', 'link' => array( 'label' => 'View role →', 'url' => '#open-application' ) ),
              array( 'title' => 'Responsables de Cocina', 'lang' => 'es', 'meta' => 'Madrid, Spain', 'link' => array( 'label' => 'View role →', 'url' => '#open-application' ) ),
          ),
          bbq_careers_head_office_roles() // inc/parts/careers.php
      )
  );
  $h_reports  = bbq_get( 'vac_h_reports', 'Reports to', 'Role details: "Reports to" label' );
  $h_purpose  = bbq_get( 'vac_h_purpose', 'Role purpose', 'Role details: heading above the purpose' );
  $h_duties   = bbq_get( 'vac_h_duties', 'Key responsibilities', 'Role details: heading above the responsibilities' );
  $h_profile  = bbq_get( 'vac_h_profile', 'Candidate profile', 'Role details: heading above the profile' );
  $h_measures = bbq_get( 'vac_h_measures', 'Success measures', 'Role details: heading above the success measures' );
  $apply      = bbq_get( 'vac_apply', 'Apply for this role', 'Role details: apply button' );
  if ( $vacancies ) :
      ?>
  <ul class="vacancy-list">
      <?php
      foreach ( $vacancies as $job ) :
          // Screen readers hear "View role: Kitchen Staff, London" (link text + role + city).
          $city    = trim( (string) preg_replace( '/\s*[,·].*$/u', '', (string) $job['meta'] ) );
          $aria    = trim( str_replace( '→', '', (string) $job['link']['label'] ) ) . ': ' . $job['title'] . ( '' !== $city ? ', ' . $city : '' );
          $lang    = sanitize_key( (string) $job['lang'] );
          $title_a = $lang ? ' lang="' . esc_attr( $lang ) . '"' : '';
          $duties  = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $job['duties'] ) ), 'strlen' ) );
          $details = '' !== trim( $job['purpose'] . $job['profile'] . $job['measures'] ) || $duties;
          if ( $details ) :
              $toggle = trim( str_replace( '→', '', (string) $job['link']['label'] ) );
              ?>
    <li class="vacancy vacancy--details">
      <details class="vacancy__more">
        <summary class="vacancy__head">
          <h3 class="vacancy__title"<?php echo $title_a; // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php bbq_e( $job['title'] ); ?></h3>
              <?php if ( $job['meta'] ) : ?>
          <span class="vacancy__meta"><?php bbq_e( $job['meta'] ); ?></span>
              <?php endif; ?>
          <span class="vacancy__link vacancy__toggle"><?php bbq_e( '' !== $toggle ? $toggle : 'View role' ); ?> <span class="vacancy__chev" aria-hidden="true"></span></span>
        </summary>
        <div class="vacancy__body">
              <?php if ( '' !== trim( (string) $job['reports'] ) ) : ?>
          <p class="vacancy__reports"><strong><?php bbq_e( $h_reports ); ?></strong> <?php bbq_e( $job['reports'] ); ?></p>
              <?php endif; ?>
              <?php if ( '' !== trim( (string) $job['purpose'] ) ) : ?>
          <h4 class="vacancy__h"><?php bbq_e( $h_purpose ); ?></h4>
          <p><?php bbq_e( $job['purpose'] ); ?></p>
              <?php endif; ?>
              <?php if ( $duties ) : ?>
          <h4 class="vacancy__h"><?php bbq_e( $h_duties ); ?></h4>
          <ul class="vacancy__duties">
                  <?php foreach ( $duties as $duty ) : ?>
            <li><?php bbq_e( $duty ); ?></li>
                  <?php endforeach; ?>
          </ul>
              <?php endif; ?>
              <?php if ( '' !== trim( (string) $job['profile'] ) ) : ?>
          <h4 class="vacancy__h"><?php bbq_e( $h_profile ); ?></h4>
          <p><?php bbq_e( $job['profile'] ); ?></p>
              <?php endif; ?>
              <?php if ( '' !== trim( (string) $job['measures'] ) ) : ?>
          <h4 class="vacancy__h"><?php bbq_e( $h_measures ); ?></h4>
          <p><?php bbq_e( $job['measures'] ); ?></p>
              <?php endif; ?>
              <?php if ( '' !== trim( (string) $job['link']['url'] ) && '' !== trim( $apply ) ) : ?>
          <div class="btn-row"><a class="btn btn--red"<?php bbq_link_attrs( array( 'url' => $job['link']['url'], 'new_tab' => $job['link']['new_tab'] ), ' data-apply-role="' . esc_attr( $job['title'] ) . '"' . ( '' !== (string) $job['area'] ? ' data-apply-area="' . esc_attr( $job['area'] ) . '"' : '' ) ); ?>><?php bbq_e( $apply ); ?> <span class="btn__chip"><?php bbq_icon( 'arrow' ); ?></span></a></div>
              <?php endif; ?>
        </div>
      </details>
    </li>
          <?php else : ?>
    <li class="vacancy">
      <div class="vacancy__role">
        <h3 class="vacancy__title"<?php echo $title_a; // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php bbq_e( $job['title'] ); ?></h3>
        <?php if ( $job['meta'] ) : ?>
        <p class="vacancy__meta"><?php bbq_e( $job['meta'] ); ?></p>
        <?php endif; ?>
      </div>
              <?php if ( $job['link']['label'] ) : ?>
      <a class="vacancy__link"<?php bbq_link_attrs( $job['link'], ' aria-label="' . esc_attr( $aria ) . '"' ); ?>><?php bbq_e( $job['link']['label'] ); ?></a>
              <?php endif; ?>
    </li>
          <?php endif; ?>
      <?php endforeach; ?>
  </ul>
  <?php endif; ?>
  <!-- Empty state: shown instead of the list when there are no vacancies -->
  <div class="empty-state"<?php echo $vacancies ? ' hidden' : ''; ?>>
    <h3 class="empty-state__title"><?php bbq_text( 'empty_title', 'No open positions right now', 'No vacancies: heading' ); ?></h3>
    <p class="empty-state__text"><?php bbq_textarea( 'empty_text', "New roles open as we grow. Send us an open application and we'll keep you in mind for your country.", 'No vacancies: text' ); ?></p>
  </div>
</section>

<?php
/**
 * Section "Follow ChiBBoQ (Instagram and TikTok)" (ChiBBoQ and friends page) · ACF layout: chibboq_follow
 * One card per account: icon, name and handle over two of its posts; the whole card links to the account.
 * Images: creatives from the brand's accounts (as on bbqglobal.com/about/chibboq), 380×340.
 */
defined( 'ABSPATH' ) || exit;

$networks = array(
	'instagram' => 'Instagram',
	'tiktok'    => 'TikTok',
	'facebook'  => 'Facebook',
	'linkedin'  => 'LinkedIn',
);
?>
<!-- Follow ChiBBoQ (social cards) -->
<?php bbq_section( 'Follow ChiBBoQ (Instagram and TikTok)' ); ?>
<section class="section follow" id="follow" aria-labelledby="follow-title">
  <div class="section-head">
    <span class="eyebrow"><?php bbq_text( 'follow_eyebrow', 'Follow ChiBBoQ', 'Label' ); ?></span>
    <h2 class="h2" id="follow-title"><?php bbq_text( 'follow_title', 'Catch ChiBBoQ online', 'Heading' ); ?></h2>
    <p class="lead"><?php bbq_textarea( 'follow_lead', 'New drawings, short videos and surprise visits from Genesis Village. Follow ChiBBoQ on Instagram, and dance along with bb.q Chicken USA on TikTok.', 'Intro text' ); ?></p>
  </div>
  <div class="follow__grid">
    <?php
    $accounts = bbq_rows(
        'follow_accounts',
        'Accounts',
        array(
            'network' => array( 'select', 'Network (icon)', $networks ),
            'name'    => array( 'text', 'Name' ),
            'handle'  => array( 'text', 'Account (@name)' ),
            'url'     => array( 'text', 'Address (https://…)' ),
            'img1'    => array( 'image', 'Post 1 (about 380×340)' ),
            'img2'    => array( 'image', 'Post 2 (about 380×340)' ),
        ),
        array(
            array( 'network' => 'instagram', 'name' => 'Instagram', 'handle' => '@chibboq_official', 'url' => 'https://www.instagram.com/chibboq_official/', 'img1' => 'chibboq-instagram-1.png', 'img2' => 'chibboq-instagram-2.png' ),
            array( 'network' => 'tiktok', 'name' => 'TikTok', 'handle' => '@bbqchickenus', 'url' => 'https://www.tiktok.com/@bbqchickenus', 'img1' => 'chibboq-tiktok-1.png', 'img2' => 'chibboq-tiktok-2.png' ),
        )
    );
    foreach ( $accounts as $account ) :
        $url = trim( (string) $account['url'] );
        if ( '' === $url ) {
            continue;
        }
        $network = array_key_exists( $account['network'], $networks ) ? $account['network'] : 'instagram';
        ?>
    <a class="follow-card follow-card--<?php echo esc_attr( $network ); ?>" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">
      <span class="follow-card__top">
        <span class="follow-card__icon" aria-hidden="true"><?php bbq_icon( $network ); ?></span>
        <span class="follow-card__name"><?php bbq_e( $account['name'] ); ?></span>
        <span class="follow-card__handle"><?php bbq_e( $account['handle'] ); ?></span>
        <span class="follow-card__chip" aria-hidden="true"><?php bbq_icon( 'arrow' ); ?></span>
      </span>
      <span class="follow-card__media">
        <?php foreach ( array( 'img1', 'img2' ) as $img ) : ?>
          <?php if ( ! empty( $account[ $img ] ) ) : ?>
        <?php bbq_img( $account[ $img ], array( 'alt' => '', 'width' => 380, 'height' => 340, 'loading' => 'lazy' ) ); ?>
          <?php endif; ?>
        <?php endforeach; ?>
      </span>
    </a>
    <?php endforeach; ?>
  </div>
</section>

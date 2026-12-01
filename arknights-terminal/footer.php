<?php
/**
 * Theme footer template: telemetry bar, ICP/PSB compliance, back-to-top, and shared modals.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$copyright   = (string) ak_opt( 'footer_copyright', 'Copyright © 2021-{{YEAR}} 霜风 DomeraWind. All rights reserved.' );
$copyright   = str_replace( '{{YEAR}}', wp_date( 'Y' ), $copyright );
$icp         = trim( (string) ak_opt( 'icp_record', '' ) );
$psb_label   = trim( (string) ak_opt( 'psb_record', '' ) );
$psb_code    = trim( (string) ak_opt( 'psb_record_code', '' ) );
$psb_icon    = trim( (string) ak_opt( 'psb_icon', '/layouts/beian.png' ) );
$sitemap     = trim( (string) ak_opt( 'sitemap_url', '/wp-sitemap.xml' ) );
$show_uptime = ak_opt_bool( 'web_runtime', true );
$runtime     = ak_get_runtime_days();
$post_counts = wp_count_posts( 'post' );
$pub_posts   = isset( $post_counts->publish ) ? (int) $post_counts->publish : 0;
$total_views = ak_get_total_site_views();
?>
</main>

<footer class="ak-footer" role="contentinfo">
	<div class="ak-hazard-strip" aria-hidden="true"></div>
	<div class="ak-footer-inner">
		<div class="ak-footer-meta">
			<div><?php echo wp_kses_post( $copyright ); ?></div>
			<div class="ak-footer-links">
				<?php if ( '' !== $icp ) : ?>
					<a href="https://beian.miit.gov.cn/" target="_blank" rel="nofollow noopener noreferrer"><?php echo esc_html( $icp ); ?></a>
				<?php endif; ?>
				<?php if ( '' !== $psb_label ) : ?>
					<?php
					$psb_href = '' !== $psb_code
						? 'http://www.beian.gov.cn/portal/registerSystemInfo?recordcode=' . rawurlencode( $psb_code )
						: 'http://www.beian.gov.cn/';
					?>
					<a class="ak-psb-link" href="<?php echo esc_url( $psb_href ); ?>" target="_blank" rel="nofollow noopener noreferrer">
						<?php if ( '' !== $psb_icon ) : ?>
							<img src="<?php echo esc_url( $psb_icon ); ?>" alt="" width="16" height="16" />
						<?php endif; ?>
						<span><?php echo esc_html( $psb_label ); ?></span>
					</a>
				<?php endif; ?>
				<?php if ( '' !== $sitemap ) : ?>
					<a href="<?php echo esc_url( $sitemap ); ?>">Sitemap</a>
				<?php endif; ?>
				<a href="<?php echo esc_url( get_feed_link() ); ?>">RSS</a>
			</div>
		</div>

		<div class="ak-footer-telemetry">
			<span class="ak-chip ak-chip--telemetry">
				<span class="ak-status-beacon" aria-hidden="true"></span>
				<span>STATUS: ONLINE</span>
			</span>
			<?php if ( $show_uptime ) : ?>
				<span class="ak-chip ak-chip--telemetry">UPTIME // <?php echo esc_html( number_format_i18n( $runtime ) ); ?> DAYS</span>
			<?php endif; ?>
			<span class="ak-chip ak-chip--telemetry">ARCHIVES // <?php echo esc_html( sprintf( '%02d', $pub_posts ) ); ?></span>
			<span class="ak-chip ak-chip--telemetry">VIEWS // <?php echo esc_html( ak_format_count( $total_views ) ); ?></span>
			<span class="ak-chip">ARKNIGHTS TERMINAL</span>
		</div>
	</div>
</footer>

<button type="button" id="ak-back-top" class="ak-back-top" aria-label="返回顶部">
	<?php echo ak_icon( 'arrow-up' ); ?>
</button>

<?php get_template_part( 'template-parts/modals' ); ?>
<?php wp_footer(); ?>
</body>
</html>

<?php
/**
 * Category cover image compatibility with H-Siren (z_taxonomy_image option key).
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get category cover image URL if configured.
 *
 * @param int|null $term_id Category term ID.
 */
function ak_get_taxonomy_image_url( ?int $term_id = null ): string {
	if ( ! $term_id ) {
		if ( is_category() || is_tag() || is_tax() ) {
			$obj     = get_queried_object();
			$term_id = ( $obj && isset( $obj->term_id ) ) ? (int) $obj->term_id : 0;
		}
	}
	if ( ! $term_id ) {
		return '';
	}
	$url = get_option( 'z_taxonomy_image' . $term_id, '' );
	return is_string( $url ) ? esc_url( $url ) : '';
}

/**
 * Add image URL field when creating a category in admin.
 */
function ak_category_add_image_field(): void {
	wp_enqueue_media();
	?>
	<div class="form-field term-ak-image-wrap">
		<label for="zci_taxonomy_image">分类战术封面图 URL</label>
		<input type="url" name="zci_taxonomy_image" id="zci_taxonomy_image" value="" class="ak-tax-img-input" />
		<p class="description">兼容原主题分类封面存储键 (z_taxonomy_image)。</p>
		<button type="button" class="button ak-tax-upload-btn" style="margin-top:6px;">选择媒体图片</button>
	</div>
	<?php
}
add_action( 'category_add_form_fields', 'ak_category_add_image_field' );

/**
 * Edit image URL field on existing category screen.
 */
function ak_category_edit_image_field( \WP_Term $term ): void {
	wp_enqueue_media();
	$val = (string) get_option( 'z_taxonomy_image' . $term->term_id, '' );
	?>
	<tr class="form-field term-ak-image-wrap">
		<th scope="row"><label for="zci_taxonomy_image">分类战术封面图 URL</label></th>
		<td>
			<input type="url" name="zci_taxonomy_image" id="zci_taxonomy_image" value="<?php echo esc_attr( $val ); ?>" class="regular-text ak-tax-img-input" />
			<button type="button" class="button ak-tax-upload-btn">选择媒体图片</button>
			<p class="description">兼容原主题分类封面存储键 (z_taxonomy_image)。</p>
		</td>
	</tr>
	<?php
}
add_action( 'category_edit_form_fields', 'ak_category_edit_image_field' );

/**
 * Save category image URL on create/edit.
 */
function ak_save_taxonomy_image( int $term_id ): void {
	if ( isset( $_POST['zci_taxonomy_image'] ) ) {
		$url = esc_url_raw( wp_unslash( $_POST['zci_taxonomy_image'] ) );
		update_option( 'z_taxonomy_image' . $term_id, $url );
	}
}
add_action( 'created_category', 'ak_save_taxonomy_image' );
add_action( 'edited_category', 'ak_save_taxonomy_image' );

/**
 * Output lightweight admin media uploader JS on taxonomy pages.
 */
function ak_tax_admin_media_js(): void {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->base, array( 'edit-tags', 'term' ), true ) ) {
		return;
	}
	?>
	<script>
	document.addEventListener('click', function (e) {
		var btn = e.target.closest('.ak-tax-upload-btn');
		if (!btn || typeof wp === 'undefined' || !wp.media) return;
		e.preventDefault();
		var frame = wp.media({ title: '选择分类封面图', multiple: false });
		frame.on('select', function () {
			var attachment = frame.state().get('selection').first().toJSON();
			var input = document.getElementById('zci_taxonomy_image');
			if (input && attachment.url) input.value = attachment.url;
		});
		frame.open();
	});
	</script>
	<?php
}
add_action( 'admin_footer', 'ak_tax_admin_media_js' );

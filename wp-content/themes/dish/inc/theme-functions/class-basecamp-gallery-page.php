<?php
/**
 * Gallery page template meta boxes and frontend helpers.
 *
 * @package basecamp
 */

declare( strict_types=1 );

namespace Basecamp\ThemeFunctions;

if ( ! \defined( 'ABSPATH' ) ) {
	exit;
}

final class GalleryPage {

	private const TEMPLATE = 'page-gallery.php';
	private const STUDIO_RENTAL_SLUG = 'studio-rental';
	private const GALLERY_META_KEY = '_basecamp_gallery_ids';
	private const CONTENT_META_KEY = '_basecamp_content_2';

	public static function init(): void {
		if ( is_admin() ) {
			add_action( 'add_meta_boxes_page', [ __CLASS__, 'register_meta_boxes' ], 10, 1 );
			add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue_admin_assets' ] );
			add_action( 'save_post_page', [ __CLASS__, 'save' ], 10, 2 );
		}

		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_frontend_assets' ] );
	}

	/**
	 * Register gallery controls for gallery templates and the studio rental page.
	 */
	public static function register_meta_boxes( \WP_Post $post ): void {
		if ( ! self::supports_gallery( $post ) ) {
			return;
		}

		add_meta_box(
			'basecamp_gallery_images',
			__( 'Gallery', 'basecamp' ),
			[ __CLASS__, 'render_gallery_meta_box' ],
			'page',
			'normal',
			'high'
		);

		if ( self::uses_gallery_template( $post ) ) {
			add_meta_box(
				'basecamp_secondary_content',
				__( 'Secondary Content', 'basecamp' ),
				[ __CLASS__, 'render_content_meta_box' ],
				'page',
				'normal',
				'default'
			);
		}
	}

	/**
	 * Load the media modal and sortable support on gallery page edit screens.
	 */
	public static function enqueue_admin_assets( string $hook ): void {
		if ( ! \in_array( $hook, [ 'post.php', 'post-new.php' ], true ) ) {
			return;
		}

		global $post;
		if ( ! $post instanceof \WP_Post || ! self::supports_gallery( $post ) ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_editor();
		wp_enqueue_script( 'jquery-ui-sortable' );
	}

	public static function render_gallery_meta_box( \WP_Post $post ): void {
		$gallery_ids = self::get_gallery_ids( $post->ID );
		wp_nonce_field( 'basecamp_gallery_page_save', 'basecamp_gallery_page_nonce' );
		?>
		<p class="description"><?php esc_html_e( 'Add images, then drag them to set their display order.', 'basecamp' ); ?></p>
		<input type="hidden" id="basecamp-gallery-ids" name="basecamp_gallery_ids" value="<?php echo esc_attr( wp_json_encode( $gallery_ids ) ); ?>">
		<ul id="basecamp-gallery-preview" class="basecamp-gallery-preview">
			<?php foreach ( $gallery_ids as $attachment_id ) : ?>
				<li class="basecamp-gallery-preview__item" data-id="<?php echo esc_attr( (string) $attachment_id ); ?>">
					<span class="basecamp-gallery-preview__handle" aria-hidden="true">&#9776;</span>
					<?php echo wp_get_attachment_image( $attachment_id, 'thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<button type="button" class="basecamp-gallery-preview__remove button-link-delete" aria-label="<?php esc_attr_e( 'Remove image', 'basecamp' ); ?>">&times;</button>
				</li>
			<?php endforeach; ?>
		</ul>
		<p>
			<button type="button" class="button" id="basecamp-gallery-add"><?php esc_html_e( 'Add Images', 'basecamp' ); ?></button>
			<button type="button" class="button button-link-delete" id="basecamp-gallery-clear" <?php echo empty( $gallery_ids ) ? 'hidden' : ''; ?>><?php esc_html_e( 'Clear Gallery', 'basecamp' ); ?></button>
		</p>
		<style>
			.basecamp-gallery-preview { display: flex; flex-wrap: wrap; gap: 12px; margin: 12px 0; }
			.basecamp-gallery-preview__item { position: relative; list-style: none; margin: 0; padding: 22px 4px 4px; border: 1px solid #c3c4c7; background: #fff; cursor: grab; }
			.basecamp-gallery-preview__item img { display: block; width: 100px; height: 100px; object-fit: cover; }
			.basecamp-gallery-preview__handle { position: absolute; inset: 3px auto auto 6px; color: #646970; }
			.basecamp-gallery-preview__remove { position: absolute; inset: 0 4px auto auto; border: 0; background: transparent; font-size: 20px; line-height: 1.2; cursor: pointer; }
			.basecamp-gallery-preview__item.ui-sortable-helper { cursor: grabbing; }
		</style>
		<script>
		(function () {
			'use strict';

			function init() {
				var $ = window.jQuery;
				var input = document.getElementById('basecamp-gallery-ids');
				var preview = document.getElementById('basecamp-gallery-preview');
				var addButton = document.getElementById('basecamp-gallery-add');
				var clearButton = document.getElementById('basecamp-gallery-clear');

				if (!input || !preview || !addButton || !clearButton || !$ || !$.fn.sortable || !window.wp || !wp.media) {
					return;
				}

			function syncIds() {
				var ids = [];
				preview.querySelectorAll('.basecamp-gallery-preview__item').forEach(function (item) {
					ids.push(parseInt(item.dataset.id, 10));
				});
				input.value = JSON.stringify(ids);
				clearButton.hidden = ids.length === 0;
			}

			function appendImage(attachment) {
				var attributes = attachment.toJSON();
				var item = document.createElement('li');
				var image = document.createElement('img');
				var handle = document.createElement('span');
				var remove = document.createElement('button');

				item.className = 'basecamp-gallery-preview__item';
				item.dataset.id = attributes.id;
				handle.className = 'basecamp-gallery-preview__handle';
				handle.setAttribute('aria-hidden', 'true');
				handle.innerHTML = '&#9776;';
				image.src = attributes.sizes && attributes.sizes.thumbnail ? attributes.sizes.thumbnail.url : attributes.url;
				image.alt = '';
				remove.type = 'button';
				remove.className = 'basecamp-gallery-preview__remove button-link-delete';
				remove.setAttribute('aria-label', '<?php echo esc_js( __( 'Remove image', 'basecamp' ) ); ?>');
				remove.textContent = '\u00d7';
				item.append(handle, image, remove);
				preview.appendChild(item);
			}

			$(preview).sortable({
				items: '.basecamp-gallery-preview__item',
				handle: '.basecamp-gallery-preview__handle',
				placeholder: 'basecamp-gallery-preview__placeholder',
				update: syncIds
			});

			addButton.addEventListener('click', function (event) {
				event.preventDefault();
				var frame = wp.media({
					title: '<?php echo esc_js( __( 'Select Gallery Images', 'basecamp' ) ); ?>',
					button: { text: '<?php echo esc_js( __( 'Add to Gallery', 'basecamp' ) ); ?>' },
					library: { type: 'image' },
					multiple: true
				});

				frame.on('select', function () {
					frame.state().get('selection').each(function (attachment) {
						if (!preview.querySelector('[data-id="' + attachment.id + '"]')) {
							appendImage(attachment);
						}
					});
					syncIds();
				});
				frame.open();
			});

			preview.addEventListener('click', function (event) {
				var button = event.target.closest('.basecamp-gallery-preview__remove');
				if (!button) {
					return;
				}
				button.closest('.basecamp-gallery-preview__item').remove();
				syncIds();
			});

			clearButton.addEventListener('click', function (event) {
				event.preventDefault();
				preview.replaceChildren();
				syncIds();
			});
			}

			if (document.readyState === 'loading') {
				document.addEventListener('DOMContentLoaded', init);
			} else {
				init();
			}
		})();
		</script>
		<?php
	}

	public static function render_content_meta_box( \WP_Post $post ): void {
		wp_editor(
			self::get_secondary_content( $post->ID ),
			'basecamp_content_2',
			[
				'textarea_name' => 'basecamp_content_2',
				'media_buttons' => true,
				'teeny'         => false,
				'textarea_rows' => 12,
			]
		);
	}

	/**
	 * Sanitize and save both gallery page fields.
	 */
	public static function save( int $post_id, \WP_Post $post ): void {
		if ( ! self::supports_gallery( $post ) ) {
			return;
		}
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		$nonce = isset( $_POST['basecamp_gallery_page_nonce'] ) && \is_string( $_POST['basecamp_gallery_page_nonce'] )
			? sanitize_text_field( (string) wp_unslash( $_POST['basecamp_gallery_page_nonce'] ) )
			: '';
		if ( ! wp_verify_nonce( $nonce, 'basecamp_gallery_page_save' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$raw_ids = isset( $_POST['basecamp_gallery_ids'] ) && \is_string( $_POST['basecamp_gallery_ids'] )
			? sanitize_text_field( (string) wp_unslash( $_POST['basecamp_gallery_ids'] ) )
			: '[]';
		$decoded = json_decode( $raw_ids, true );
		$gallery_ids = [];

		if ( \is_array( $decoded ) ) {
			foreach ( array_map( 'absint', $decoded ) as $attachment_id ) {
				if ( $attachment_id && wp_attachment_is_image( $attachment_id ) ) {
					$gallery_ids[] = $attachment_id;
				}
			}
		}
		update_post_meta( $post_id, self::GALLERY_META_KEY, wp_json_encode( array_values( array_unique( $gallery_ids ) ) ) );

		if ( self::uses_gallery_template( $post ) ) {
			$raw_content = isset( $_POST['basecamp_content_2'] ) && \is_string( $_POST['basecamp_content_2'] )
				? wp_unslash( $_POST['basecamp_content_2'] )
				: '';
			$content = wp_kses_post( $raw_content );
			if ( '' === trim( $content ) ) {
				delete_post_meta( $post_id, self::CONTENT_META_KEY );
			} else {
				update_post_meta( $post_id, self::CONTENT_META_KEY, $content );
			}
		}
	}

	public static function get_gallery_ids( ?int $post_id = null ): array {
		$post_id = $post_id ?: (int) get_the_ID();
		$raw = get_post_meta( $post_id, self::GALLERY_META_KEY, true );
		if ( \is_array( $raw ) ) {
			$ids = $raw;
		} else {
			$decoded = json_decode( (string) $raw, true );
			$ids = \is_array( $decoded ) ? $decoded : [];
		}

		return array_values( array_filter( array_unique( array_map( 'absint', $ids ) ), 'wp_attachment_is_image' ) );
	}

	public static function get_secondary_content( ?int $post_id = null ): string {
		$post_id = $post_id ?: (int) get_the_ID();
		return (string) get_post_meta( $post_id, self::CONTENT_META_KEY, true );
	}

	/**
	 * Output the secondary rich-text content with standard WordPress filters.
	 */
	public static function the_secondary_content( ?int $post_id = null ): void {
		echo apply_filters( 'the_content', self::get_secondary_content( $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Load Swiper only on pages that can render the gallery.
	 */
	public static function enqueue_frontend_assets(): void {
		$is_gallery_page = is_page_template( self::TEMPLATE ) || is_page( self::STUDIO_RENTAL_SLUG );
		if ( ! $is_gallery_page || empty( self::get_gallery_ids() ) ) {
			return;
		}

		// wp_enqueue_style( 'dish-swiper', site_url( '/assets/css/resources/swiper.min.css' ), [], '11.2.7' );
		wp_enqueue_script( 'dish-swiper', site_url( '/assets/js/resources/swiper.min.js' ), [], '11.2.7', true );
		wp_add_inline_script(
			'dish-swiper',
			'(function () { "use strict"; function init() { document.querySelectorAll(".basecamp-gallery-swiper").forEach(function (element) { if (element.swiper) { return; } new Swiper(element, { loop: element.querySelectorAll(".swiper-slide").length > 1, slidesPerView: 1, lazy: true, centeredSlides: true, keyboard: { enabled: true, onlyInViewport: true }, spaceBetween: 0, pagination: { el: element.querySelector(".swiper-pagination"), clickable: true }, navigation: { nextEl: element.querySelector(".swiper-button-next"), prevEl: element.querySelector(".swiper-button-prev") } }); }); } if (document.readyState === "loading") { document.addEventListener("DOMContentLoaded", init); } else { init(); } }());'
		);
	}

	private static function supports_gallery( \WP_Post $post ): bool {
		return self::uses_gallery_template( $post ) || self::is_studio_rental_page( $post );
	}

	private static function uses_gallery_template( \WP_Post $post ): bool {
		return 'page' === $post->post_type && self::TEMPLATE === get_page_template_slug( $post );
	}

	private static function is_studio_rental_page( \WP_Post $post ): bool {
		return 'page' === $post->post_type && self::STUDIO_RENTAL_SLUG === $post->post_name;
	}
}

GalleryPage::init();

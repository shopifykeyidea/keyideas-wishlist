<?php
/**
 * Wishlist table.
 *
 * Copy this file to yourtheme/keyideas-wishlist/wishlist.php to change it.
 * Keep the data-kiwl-* attributes and kiwl-* classes: the script uses them.
 *
 * @package KeyideasWishlist
 *
 * @var int                              $list_id     List shown, 0 when the visitor has none.
 * @var array<int, array<string, mixed>> $rows        Rows (see WishlistTable::get_rows()).
 * @var array<string, string>            $columns     Column key => heading.
 * @var bool                             $is_own      The visitor's own list.
 * @var bool                             $is_shared   A list opened through a share link.
 * @var bool                             $is_unavailable The share link is wrong, or sharing is off.
 * @var bool                             $needs_login Guests are off and the visitor is not logged in.
 * @var string                           $login_url   My account page.
 * @var string                           $shop_url    Shop page.
 * @var string                           $share_url   Share link, or ''.
 * @var array<string, array>             $share_links Share buttons (see ShareLinks::get()).
 * @var string                           $share_text  Text before the share buttons, or ''.
 * @var string[]                         $wrapper_classes Extra classes of the wrapper (kiwl_wishlist_classes filter).
 */

defined( 'ABSPATH' ) || exit;

$kiwl_classes      = array_merge( array( 'kiwl-wishlist' ), $is_shared ? array( 'is-shared' ) : array(), isset( $wrapper_classes ) ? (array) $wrapper_classes : array() );
$kiwl_button_class = trim( 'button ' . ( function_exists( 'wc_wp_theme_get_element_class_name' ) ? wc_wp_theme_get_element_class_name( 'button' ) : '' ) );
?>
<div class="<?php echo esc_attr( implode( ' ', array_filter( $kiwl_classes ) ) ); ?>" data-kiwl-wishlist="<?php echo esc_attr( $is_own ? 'own' : 'shared' ); ?>" data-kiwl-list-id="<?php echo esc_attr( $list_id ); ?>">

	<?php if ( $needs_login ) : ?>
		<p class="kiwl-wishlist__message">
			<?php esc_html_e( 'Please log in to see your wishlist.', 'keyideas-wishlist' ); ?>
			<a class="<?php echo esc_attr( $kiwl_button_class ); ?>" href="<?php echo esc_url( $login_url ); ?>"><?php esc_html_e( 'Log in', 'keyideas-wishlist' ); ?></a>
		</p>
	</div>
		<?php
		return;
	endif;
	?>

	<?php if ( ! empty( $is_unavailable ) ) : ?>
		<p class="kiwl-wishlist__message">
			<?php esc_html_e( 'This shared wishlist is not available.', 'keyideas-wishlist' ); ?>
			<?php if ( $shop_url ) : ?>
				<a class="<?php echo esc_attr( $kiwl_button_class ); ?>" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'Return to shop', 'keyideas-wishlist' ); ?></a>
			<?php endif; ?>
		</p>
	</div>
		<?php
		return;
	endif;
	?>

	<?php if ( $is_shared ) : ?>
		<p class="kiwl-wishlist__message"><?php esc_html_e( 'You are looking at a wishlist someone shared with you.', 'keyideas-wishlist' ); ?></p>
	<?php endif; ?>

	<?php
	/**
	 * Fires before the wishlist table.
	 *
	 * @param int  $list_id List shown, 0 when the visitor has none.
	 * @param bool $is_own  Whether the visitor owns the list.
	 */
	do_action( 'kiwl_wishlist_before_table', $list_id, $is_own );
	?>

	<table class="kiwl-table shop_table shop_table_responsive"<?php echo esc_attr( $rows ? '' : ' hidden' ); ?>>
		<thead>
			<tr>
				<?php foreach ( $columns as $kiwl_key => $kiwl_heading ) : ?>
					<th class="kiwl-col-<?php echo esc_attr( $kiwl_key ); ?>" scope="col">
						<?php if ( in_array( $kiwl_key, array( 'image', 'remove' ), true ) ) : ?>
							<span class="screen-reader-text"><?php echo esc_html( $kiwl_heading ); ?></span>
						<?php else : ?>
							<?php echo esc_html( $kiwl_heading ); ?>
						<?php endif; ?>
					</th>
				<?php endforeach; ?>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $rows as $kiwl_row ) : ?>
				<tr class="kiwl-row" data-product-id="<?php echo esc_attr( $kiwl_row['product_id'] ); ?>" data-variation-id="<?php echo esc_attr( $kiwl_row['variation_id'] ); ?>">
					<?php foreach ( $columns as $kiwl_key => $kiwl_heading ) : ?>
						<td class="kiwl-col-<?php echo esc_attr( $kiwl_key ); ?>" data-title="<?php echo esc_attr( $kiwl_heading ); ?>">
							<?php
							switch ( $kiwl_key ) {
								case 'image':
									printf( '<a href="%s">%s</a>', esc_url( $kiwl_row['url'] ), wp_kses_post( $kiwl_row['image'] ) );
									break;

								case 'name':
									printf( '<a class="kiwl-row__name" href="%s">%s</a>', esc_url( $kiwl_row['url'] ), esc_html( $kiwl_row['name'] ) );
									if ( '' !== $kiwl_row['variation'] ) {
										printf( '<span class="kiwl-row__variation">%s</span>', esc_html( $kiwl_row['variation'] ) );
									}
									break;

								case 'price':
									echo wp_kses_post( $kiwl_row['price'] );
									break;

								case 'stock':
									printf( '<span class="kiwl-stock is-%s">%s</span>', esc_attr( $kiwl_row['stock']['status'] ), esc_html( $kiwl_row['stock']['label'] ) );
									break;

								case 'date':
									echo esc_html( $kiwl_row['date'] );
									break;

								case 'add_to_cart':
									if ( 'button' === $kiwl_row['cart']['type'] ) {
										printf(
											'<button type="button" class="%s kiwl-add-to-cart" data-kiwl-action="cart">%s</button>',
											esc_attr( $kiwl_button_class ),
											esc_html( $kiwl_row['cart']['label'] )
										);
									} elseif ( 'link' === $kiwl_row['cart']['type'] ) {
										printf(
											'<a class="%s" href="%s">%s</a>',
											esc_attr( $kiwl_button_class ),
											esc_url( $kiwl_row['cart']['url'] ),
											esc_html( $kiwl_row['cart']['label'] )
										);
									}
									break;

								case 'remove':
									printf(
										'<button type="button" class="kiwl-remove" data-kiwl-action="remove" aria-label="%s"><span aria-hidden="true">&times;</span></button>',
										/* translators: %s: product name. */
										esc_attr( sprintf( __( 'Remove %s from wishlist', 'keyideas-wishlist' ), $kiwl_row['name'] ) )
									);
									break;

								default:
									/**
									 * Prints a column added through the kiwl_wishlist_columns filter.
									 *
									 * @param string $key     Column key.
									 * @param array  $row     Row.
									 * @param int    $list_id List ID.
									 */
									do_action( 'kiwl_wishlist_cell', $kiwl_key, $kiwl_row, $list_id );
									break;
							}
							?>
						</td>
					<?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<?php
	/**
	 * Fires after the wishlist table.
	 *
	 * @param int  $list_id List shown, 0 when the visitor has none.
	 * @param bool $is_own  Whether the visitor owns the list.
	 */
	do_action( 'kiwl_wishlist_after_table', $list_id, $is_own );
	?>

	<div class="kiwl-wishlist__empty"<?php echo esc_attr( $rows ? ' hidden' : '' ); ?>>
		<p>
			<?php
			if ( $is_shared ) {
				esc_html_e( 'This wishlist is empty.', 'keyideas-wishlist' );
			} else {
				esc_html_e( 'Your wishlist is empty. Tap the heart on a product to save it here.', 'keyideas-wishlist' );
			}
			?>
		</p>
		<?php if ( $shop_url ) : ?>
			<a class="<?php echo esc_attr( $kiwl_button_class ); ?>" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'Return to shop', 'keyideas-wishlist' ); ?></a>
		<?php endif; ?>
	</div>

	<?php if ( $share_url && $share_links ) : ?>
		<div class="kiwl-share"<?php echo esc_attr( $rows ? '' : ' hidden' ); ?>>
			<?php if ( '' !== $share_text ) : ?>
				<span class="kiwl-share__label" id="kiwl-share-label"><?php echo esc_html( $share_text ); ?></span>
			<?php endif; ?>
			<ul class="kiwl-share__links" <?php echo esc_attr( '' !== $share_text ? 'aria-labelledby' : 'aria-label' ); ?>="<?php echo esc_attr( '' !== $share_text ? 'kiwl-share-label' : __( 'Share your wishlist', 'keyideas-wishlist' ) ); ?>">
				<?php foreach ( $share_links as $kiwl_network => $kiwl_link ) : ?>
					<li class="kiwl-share__item is-<?php echo esc_attr( $kiwl_network ); ?>"<?php echo esc_attr( 'native-share' === $kiwl_link['action'] ? ' hidden' : '' ); ?>>
						<?php if ( '' !== $kiwl_link['action'] ) : ?>
							<button type="button" class="kiwl-share__link is-<?php echo esc_attr( $kiwl_network ); ?>" data-kiwl-action="<?php echo esc_attr( $kiwl_link['action'] ); ?>" data-url="<?php echo esc_url( $kiwl_link['url'] ); ?>" aria-label="<?php echo esc_attr( $kiwl_link['label'] ); ?>" title="<?php echo esc_attr( $kiwl_link['label'] ); ?>">
								<?php echo wp_kses_post( \KeyideasWishlist\Frontend\ShareLinks::icon( $kiwl_link['icon'] ) ); ?>
							</button>
						<?php else : ?>
							<a class="kiwl-share__link is-<?php echo esc_attr( $kiwl_network ); ?>" href="<?php echo esc_url( $kiwl_link['url'], array( 'https', 'mailto' ) ); ?>" target="<?php echo esc_attr( 0 === strpos( $kiwl_link['url'], 'mailto:' ) ? '_self' : '_blank' ); ?>" rel="noopener noreferrer" aria-label="<?php echo esc_attr( $kiwl_link['label'] ); ?>" title="<?php echo esc_attr( $kiwl_link['label'] ); ?>">
								<?php echo wp_kses_post( \KeyideasWishlist\Frontend\ShareLinks::icon( $kiwl_link['icon'] ) ); ?>
							</a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>
</div>

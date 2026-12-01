<?php
/**
 * Template: recently updated services with add-on calculator.
 *
 * Override by copying to `{your-theme}/rsa-service-addons/services-calculator.php`.
 *
 * Available variables (all pre-sanitized, still escaped on output):
 *
 * @var array $args {
 *     @type string $heading       Section heading (may be empty).
 *     @type bool   $show_delivery Whether to show the delivery estimate.
 *     @type array  $addons        Add-ons: id, label, price, cents, days.
 *     @type array  $services      Services: id, title, excerpt, url, price, days, thumbnail_id.
 *     @type string $uid           Unique ID for this instance.
 *     @type string $currency      ISO 4217 code.
 *     @type string $locale        BCP 47 locale.
 *     @type string $wrapper_attrs Pre-escaped wrapper attributes.
 * }
 *
 * @package RSA\ServiceAddons
 */

use RSA\ServiceAddons\Renderer;

defined( 'ABSPATH' ) || exit;

$rsa_heading_id = $args['uid'] . '-heading';
?>
<section <?php echo $args['wrapper_attrs']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes() / Shortcode::wrapper_attrs(). ?>
	<?php echo $args['heading'] ? 'aria-labelledby="' . esc_attr( $rsa_heading_id ) . '"' : 'aria-label="' . esc_attr__( 'Services', 'rsa-service-addons' ) . '"'; ?>
	data-rsa-services
	data-currency="<?php echo esc_attr( $args['currency'] ); ?>"
	data-locale="<?php echo esc_attr( $args['locale'] ); ?>">

	<?php if ( $args['heading'] ) : ?>
		<h2 id="<?php echo esc_attr( $rsa_heading_id ); ?>" class="rsa-services__heading"><?php echo esc_html( $args['heading'] ); ?></h2>
	<?php endif; ?>

	<?php if ( empty( $args['services'] ) ) : ?>
		<p class="rsa-services__empty"><?php esc_html_e( 'No services are available right now. Please check back soon.', 'rsa-service-addons' ); ?></p>
	<?php else : ?>
		<ul class="rsa-services__list" role="list">
			<?php
			foreach ( $args['services'] as $rsa_service ) :
				$rsa_card_id    = $args['uid'] . '-' . $rsa_service['id'];
				$rsa_has_price  = $rsa_service['price'] > 0;
				$rsa_base_cents = (int) round( $rsa_service['price'] * 100 );
				?>
				<li class="rsa-service">
					<article class="rsa-service__card" aria-labelledby="<?php echo esc_attr( $rsa_card_id ); ?>-title"
						<?php if ( $rsa_has_price ) : ?>
							data-rsa-calculator
							data-base-cents="<?php echo esc_attr( $rsa_base_cents ); ?>"
							data-base-days="<?php echo esc_attr( $rsa_service['days'] ); ?>"
						<?php endif; ?>>

						<?php if ( $rsa_service['thumbnail_id'] ) : ?>
							<div class="rsa-service__media">
								<?php
								echo wp_get_attachment_image(
									$rsa_service['thumbnail_id'],
									'medium_large',
									false,
									array(
										'class'   => 'rsa-service__image',
										'loading' => 'lazy',
										'sizes'   => '(min-width: 782px) 33vw, 100vw',
									)
								);
								?>
							</div>
						<?php endif; ?>

						<div class="rsa-service__body">
							<h3 id="<?php echo esc_attr( $rsa_card_id ); ?>-title" class="rsa-service__title">
								<a href="<?php echo esc_url( $rsa_service['url'] ); ?>"><?php echo esc_html( $rsa_service['title'] ); ?></a>
							</h3>

							<?php if ( $rsa_service['excerpt'] ) : ?>
								<p class="rsa-service__excerpt"><?php echo esc_html( $rsa_service['excerpt'] ); ?></p>
							<?php endif; ?>

							<dl class="rsa-service__meta">
								<div>
									<dt><?php esc_html_e( 'Base price', 'rsa-service-addons' ); ?></dt>
									<dd>
										<?php
										echo $rsa_has_price
											? esc_html( Renderer::format_price( $rsa_service['price'] ) )
											: esc_html__( 'Price on request', 'rsa-service-addons' );
										?>
									</dd>
								</div>
								<?php if ( $args['show_delivery'] && $rsa_service['days'] ) : ?>
									<div>
										<dt><?php esc_html_e( 'Delivery', 'rsa-service-addons' ); ?></dt>
										<dd>
											<?php
											/* translators: %d: number of days. */
											echo esc_html( sprintf( _n( '%d day', '%d days', $rsa_service['days'], 'rsa-service-addons' ), $rsa_service['days'] ) );
											?>
										</dd>
									</div>
								<?php endif; ?>
							</dl>

							<?php if ( $rsa_has_price && ! empty( $args['addons'] ) ) : ?>
								<fieldset class="rsa-service__addons">
									<legend class="rsa-service__legend"><?php esc_html_e( 'Optional add-ons', 'rsa-service-addons' ); ?></legend>

									<?php
									foreach ( $args['addons'] as $rsa_addon ) :
										$rsa_input_id = $rsa_card_id . '-' . $rsa_addon['id'];
										?>
										<div class="rsa-addon">
											<input
												type="checkbox"
												role="switch"
												class="rsa-addon__input"
												id="<?php echo esc_attr( $rsa_input_id ); ?>"
												name="<?php echo esc_attr( $rsa_card_id ); ?>-addons[]"
												value="<?php echo esc_attr( $rsa_addon['id'] ); ?>"
												data-cents="<?php echo esc_attr( $rsa_addon['cents'] ); ?>"
												data-days="<?php echo esc_attr( $rsa_addon['days'] ); ?>"
											/>
											<label class="rsa-addon__label" for="<?php echo esc_attr( $rsa_input_id ); ?>">
												<span class="rsa-addon__name"><?php echo esc_html( $rsa_addon['label'] ); ?></span>
												<span class="rsa-addon__price">
													<?php
													/* translators: %s: formatted add-on price, e.g. $50.00 */
													echo esc_html( sprintf( __( '+%s', 'rsa-service-addons' ), Renderer::format_price( $rsa_addon['price'] ) ) );
													?>
												</span>
											</label>
										</div>
									<?php endforeach; ?>
								</fieldset>

								<p class="rsa-service__estimate" aria-live="polite" aria-atomic="true">
									<span class="rsa-service__estimate-label"><?php esc_html_e( 'Estimated total:', 'rsa-service-addons' ); ?></span>
									<strong class="rsa-service__total" data-rsa-total><?php echo esc_html( Renderer::format_price( $rsa_service['price'] ) ); ?></strong>
									<?php if ( $args['show_delivery'] && $rsa_service['days'] ) : ?>
										<span class="rsa-service__eta" data-rsa-days>
											<?php
											/* translators: %d: number of days. */
											echo esc_html( sprintf( _n( 'Delivered in %d day', 'Delivered in %d days', $rsa_service['days'], 'rsa-service-addons' ), $rsa_service['days'] ) );
											?>
										</span>
									<?php endif; ?>
								</p>
							<?php endif; ?>
						</div>
					</article>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>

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
 *     @type array  $services      Services: id, title, excerpt, url, price, days, thumbnail_id, modified.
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

$rsa_sa_heading_id = $args['uid'] . '-heading';
?>
<section <?php echo $args['wrapper_attrs']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes() / Shortcode::render(). ?>
	<?php echo $args['heading'] ? 'aria-labelledby="' . esc_attr( $rsa_sa_heading_id ) . '"' : 'aria-label="' . esc_attr__( 'Services', 'rsa-service-addons' ) . '"'; ?>
	data-rsa-services
	data-currency="<?php echo esc_attr( $args['currency'] ); ?>"
	data-locale="<?php echo esc_attr( $args['locale'] ); ?>">

	<?php if ( $args['heading'] ) : ?>
		<header class="rsa-services__header">
			<h2 id="<?php echo esc_attr( $rsa_sa_heading_id ); ?>" class="rsa-services__heading"><?php echo esc_html( $args['heading'] ); ?></h2>
			<p class="rsa-services__subheading"><?php esc_html_e( 'Pick a service, add what you need, and see your estimate instantly.', 'rsa-service-addons' ); ?></p>
		</header>
	<?php endif; ?>

	<?php if ( empty( $args['services'] ) ) : ?>
		<p class="rsa-services__empty"><?php esc_html_e( 'No services are available right now. Please check back soon.', 'rsa-service-addons' ); ?></p>
	<?php else : ?>
		<ul class="rsa-services__list" role="list">
			<?php
			foreach ( $args['services'] as $rsa_sa_service ) :
				$rsa_sa_card_id    = $args['uid'] . '-' . $rsa_sa_service['id'];
				$rsa_sa_has_price  = $rsa_sa_service['price'] > 0;
				$rsa_sa_base_cents = (int) round( $rsa_sa_service['price'] * 100 );
				$rsa_sa_base_price = Renderer::format_price( $rsa_sa_service['price'] );
				$rsa_sa_show_days  = $args['show_delivery'] && $rsa_sa_service['days'];
				?>
				<li class="rsa-service">
					<article class="rsa-service__card<?php echo $rsa_sa_has_price ? '' : ' rsa-service__card--quote'; ?>" aria-labelledby="<?php echo esc_attr( $rsa_sa_card_id ); ?>-title"
						<?php if ( $rsa_sa_has_price ) : ?>
							data-rsa-calculator
							data-base-cents="<?php echo esc_attr( $rsa_sa_base_cents ); ?>"
							data-base-days="<?php echo esc_attr( $rsa_sa_service['days'] ); ?>"
						<?php endif; ?>>

						<?php if ( $rsa_sa_service['thumbnail_id'] ) : ?>
							<div class="rsa-service__media">
								<?php
								echo wp_get_attachment_image(
									$rsa_sa_service['thumbnail_id'],
									'medium_large',
									false,
									array(
										'class'   => 'rsa-service__image',
										'loading' => 'lazy',
										'sizes'   => '(min-width: 782px) 33vw, 100vw',
										'alt'     => '',
									)
								);
								?>
							</div>
						<?php endif; ?>

						<div class="rsa-service__body">
							<div class="rsa-service__top">
								<?php if ( $rsa_sa_show_days ) : ?>
									<span class="rsa-service__badge">
										<svg class="rsa-service__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 7v5l3 2" /><circle cx="12" cy="12" r="9" /></svg>
										<?php
										/* translators: %d: number of days. */
										echo esc_html( sprintf( _n( '%d-day delivery', '%d-day delivery', $rsa_sa_service['days'], 'rsa-service-addons' ), $rsa_sa_service['days'] ) );
										?>
									</span>
								<?php endif; ?>
								<?php if ( ! empty( $rsa_sa_service['modified'] ) ) : ?>
									<span class="rsa-service__updated">
										<?php
										/* translators: %s: human readable time difference, e.g. "2 hours". */
										echo esc_html( sprintf( __( 'Updated %s ago', 'rsa-service-addons' ), human_time_diff( $rsa_sa_service['modified'] ) ) );
										?>
									</span>
								<?php endif; ?>
							</div>

							<h3 id="<?php echo esc_attr( $rsa_sa_card_id ); ?>-title" class="rsa-service__title">
								<a href="<?php echo esc_url( $rsa_sa_service['url'] ); ?>"><?php echo esc_html( $rsa_sa_service['title'] ); ?></a>
							</h3>

							<?php if ( $rsa_sa_service['excerpt'] ) : ?>
								<p class="rsa-service__excerpt"><?php echo esc_html( $rsa_sa_service['excerpt'] ); ?></p>
							<?php endif; ?>

							<p class="rsa-service__price">
								<?php if ( $rsa_sa_has_price ) : ?>
									<span class="rsa-service__price-label"><?php esc_html_e( 'Starting at', 'rsa-service-addons' ); ?></span>
									<span class="rsa-service__price-value"><?php echo esc_html( $rsa_sa_base_price ); ?></span>
								<?php else : ?>
									<span class="rsa-service__price-value rsa-service__price-value--quote"><?php esc_html_e( 'Price on request', 'rsa-service-addons' ); ?></span>
								<?php endif; ?>
							</p>

							<?php if ( $rsa_sa_has_price && ! empty( $args['addons'] ) ) : ?>
								<fieldset class="rsa-service__addons">
									<legend class="rsa-service__legend"><?php esc_html_e( 'Customise with add-ons', 'rsa-service-addons' ); ?></legend>

									<div class="rsa-service__addon-list">
										<?php
										foreach ( $args['addons'] as $rsa_sa_addon ) :
											$rsa_sa_input_id = $rsa_sa_card_id . '-' . $rsa_sa_addon['id'];
											$rsa_sa_days     = (int) $rsa_sa_addon['days'];
											?>
											<label class="rsa-addon" for="<?php echo esc_attr( $rsa_sa_input_id ); ?>">
												<input
													type="checkbox"
													role="switch"
													class="rsa-addon__input"
													id="<?php echo esc_attr( $rsa_sa_input_id ); ?>"
													name="<?php echo esc_attr( $rsa_sa_card_id ); ?>-addons[]"
													value="<?php echo esc_attr( $rsa_sa_addon['id'] ); ?>"
													data-cents="<?php echo esc_attr( $rsa_sa_addon['cents'] ); ?>"
													data-days="<?php echo esc_attr( $rsa_sa_days ); ?>"
												/>
												<span class="rsa-addon__text">
													<span class="rsa-addon__name"><?php echo esc_html( $rsa_sa_addon['label'] ); ?></span>
													<?php if ( $args['show_delivery'] && $rsa_sa_days ) : ?>
														<span class="rsa-addon__effect">
															<?php
															echo esc_html(
																$rsa_sa_days < 0
																	/* translators: %d: number of days. */
																	? sprintf( _n( '%d day faster', '%d days faster', abs( $rsa_sa_days ), 'rsa-service-addons' ), abs( $rsa_sa_days ) )
																	/* translators: %d: number of days. */
																	: sprintf( _n( 'Adds %d day', 'Adds %d days', $rsa_sa_days, 'rsa-service-addons' ), $rsa_sa_days )
															);
															?>
														</span>
													<?php endif; ?>
												</span>
												<span class="rsa-addon__price">
													<?php
													/* translators: %s: formatted add-on price, e.g. $50.00 */
													echo esc_html( sprintf( __( '+%s', 'rsa-service-addons' ), Renderer::format_price( $rsa_sa_addon['price'] ) ) );
													?>
												</span>
											</label>
										<?php endforeach; ?>
									</div>
								</fieldset>

								<div class="rsa-service__estimate">
									<div class="rsa-service__estimate-row" aria-live="polite" aria-atomic="true">
										<span class="rsa-service__estimate-label"><?php esc_html_e( 'Estimated total', 'rsa-service-addons' ); ?></span>
										<strong class="rsa-service__total" data-rsa-total><?php echo esc_html( $rsa_sa_base_price ); ?></strong>
										<span class="rsa-service__breakdown" data-rsa-breakdown><?php esc_html_e( 'Base price, no add-ons selected', 'rsa-service-addons' ); ?></span>
										<?php if ( $rsa_sa_show_days ) : ?>
											<span class="rsa-service__eta" data-rsa-days>
												<?php
												/* translators: %d: number of days. */
												echo esc_html( sprintf( _n( 'Delivered in %d day', 'Delivered in %d days', $rsa_sa_service['days'], 'rsa-service-addons' ), $rsa_sa_service['days'] ) );
												?>
											</span>
										<?php endif; ?>
									</div>
									<a class="rsa-service__cta" href="<?php echo esc_url( $rsa_sa_service['url'] ); ?>">
										<?php esc_html_e( 'View details', 'rsa-service-addons' ); ?>
										<span class="rsa-service__sr-only">
											<?php
											/* translators: %s: service title. */
											echo esc_html( sprintf( __( 'for %s', 'rsa-service-addons' ), $rsa_sa_service['title'] ) );
											?>
										</span>
									</a>
								</div>
							<?php else : ?>
								<div class="rsa-service__estimate rsa-service__estimate--quote">
									<p class="rsa-service__quote-note"><?php esc_html_e( 'Every project in this service is scoped individually.', 'rsa-service-addons' ); ?></p>
									<a class="rsa-service__cta" href="<?php echo esc_url( $rsa_sa_service['url'] ); ?>">
										<?php esc_html_e( 'Request a quote', 'rsa-service-addons' ); ?>
										<span class="rsa-service__sr-only">
											<?php
											/* translators: %s: service title. */
											echo esc_html( sprintf( __( 'for %s', 'rsa-service-addons' ), $rsa_sa_service['title'] ) );
											?>
										</span>
									</a>
								</div>
							<?php endif; ?>
						</div>
					</article>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>

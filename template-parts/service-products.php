<?php
/**
 * Service products from the catalog (tag Service / Services).
 * Cards use the same look as the sample service cards. Contact us opens a modal
 * with the full description and the TargetWeb lead form.
 *
 * @package Stockline
 */

$items  = function_exists( 'sln_service_catalog_items' ) ? sln_service_catalog_items() : array();
$crm_on = $items && function_exists( 'sln_service_crm_enabled' ) && sln_service_crm_enabled();
if ( ! $items ) {
	return;
}
?>
<section class="sl-section sl-pad"><div class="sl-wrap sl-callouts">
	<?php foreach ( $items as $item ) : ?>
		<div class="sl-callout sl-svc-card">
			<h3><?php echo esc_html( $item['title'] ); ?></h3>
			<?php if ( '' !== $item['short'] ) : ?><p><?php echo esc_html( $item['short'] ); ?></p><?php endif; ?>
			<?php if ( '' !== $item['price'] ) : ?><div class="sl-mono sl-link sl-svc-card__price"><?php echo esc_html( $item['price'] ); ?></div><?php endif; ?>
			<div class="sl-svc-card__actions">
				<?php if ( $crm_on ) : ?>
					<div id="sl-svc-full-<?php echo absint( $item['id'] ); ?>" hidden><?php echo $item['full']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized with wp_kses_post() when built. ?></div>
					<button type="button" class="sl-btn" data-svc-open data-tw-crm-open data-product-id="<?php echo absint( $item['id'] ); ?>" data-product="<?php echo esc_attr( $item['title'] ); ?>" data-svc-title="<?php echo esc_attr( $item['title'] ); ?>" data-svc-price="<?php echo esc_attr( $item['price'] ); ?>" data-svc-full="sl-svc-full-<?php echo absint( $item['id'] ); ?>"><?php esc_html_e( 'Contact us', 'stockline-vs3' ); ?></button>
				<?php else : ?>
					<a class="sl-btn" href="<?php echo esc_url( add_query_arg( 'product', rawurlencode( $item['title'] ), home_url( '/contact/' ) ) ); ?>"><?php esc_html_e( 'Contact us', 'stockline-vs3' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
	<?php endforeach; ?>
</div></section>

<?php if ( $crm_on ) : ?>
<div class="sl-modal sl-svc-modal" id="sl-svc-modal" hidden>
	<div class="sl-modal-backdrop" data-svc-close></div>
	<div class="sl-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="sl-svc-modal-title">
		<button type="button" class="sl-modal-x sl-svc-modal__x" data-svc-close aria-label="<?php esc_attr_e( 'Close', 'stockline-vs3' ); ?>">&times;</button>
		<div class="sl-svc-modal__grid">
			<div class="sl-svc-modal__details">
				<h2 id="sl-svc-modal-title" data-svc-modal-title></h2>
				<p class="sl-mono sl-link" data-svc-modal-price></p>
				<div class="sl-svc-modal__copy" data-svc-modal-copy></div>
			</div>
			<div class="sl-svc-modal__form">
				<?php // The TargetWeb plugin fills #leads-form-div and picks up the product from the clicked button. ?>
				<div id="tw-crm-popup">
					<div id="leads-form-div"></div>
				</div>
			</div>
		</div>
	</div>
</div>
<script>
( function () {
	var modal = document.getElementById( 'sl-svc-modal' );
	if ( ! modal ) { return; }
	var title = modal.querySelector( '[data-svc-modal-title]' );
	var price = modal.querySelector( '[data-svc-modal-price]' );
	var copy  = modal.querySelector( '[data-svc-modal-copy]' );
	var opener = null;

	function openModal( trigger ) {
		var full = document.getElementById( trigger.getAttribute( 'data-svc-full' ) || '' );
		opener = trigger;
		title.textContent = trigger.getAttribute( 'data-svc-title' ) || '';
		price.textContent = trigger.getAttribute( 'data-svc-price' ) || '';
		price.hidden = ! price.textContent;
		copy.innerHTML = full ? full.innerHTML : '';
		copy.hidden = ! copy.textContent.trim();
		modal.hidden = false;
		var first = modal.querySelector( '.sl-svc-modal__x' );
		if ( first ) { first.focus(); }
	}
	function closeModal() {
		modal.hidden = true;
		if ( opener ) { opener.focus(); }
	}
	document.addEventListener( 'click', function ( e ) {
		var trigger = e.target.closest( '[data-svc-open]' );
		if ( trigger ) { openModal( trigger ); return; }
		if ( ! modal.hidden && e.target.closest( '[data-svc-close]' ) ) { closeModal(); }
	} );
} )();
</script>
<?php endif; ?>

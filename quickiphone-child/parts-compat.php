<?php
/**
 * eSIM compatibility checker (shared block, shown above the footer on product pages).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$qi_phones = array(
	'Apple'    => array( 'iPhone XR', 'iPhone XS', 'iPhone XS Max', 'iPhone 11', 'iPhone 11 Pro', 'iPhone 11 Pro Max', 'iPhone SE (2020)', 'iPhone 12 mini', 'iPhone 12', 'iPhone 12 Pro', 'iPhone 12 Pro Max', 'iPhone 13 mini', 'iPhone 13', 'iPhone 13 Pro', 'iPhone 13 Pro Max', 'iPhone SE (2022)', 'iPhone 14', 'iPhone 14 Plus', 'iPhone 14 Pro', 'iPhone 14 Pro Max', 'iPhone 15', 'iPhone 15 Plus', 'iPhone 15 Pro', 'iPhone 15 Pro Max', 'iPhone 16', 'iPhone 16 Plus', 'iPhone 16 Pro', 'iPhone 16 Pro Max' ),
	'Samsung'  => array( 'Galaxy S20', 'Galaxy S20+', 'Galaxy S20 Ultra', 'Galaxy S21', 'Galaxy S21+', 'Galaxy S21 Ultra', 'Galaxy S22', 'Galaxy S22+', 'Galaxy S22 Ultra', 'Galaxy S23', 'Galaxy S23+', 'Galaxy S23 Ultra', 'Galaxy S24', 'Galaxy S24+', 'Galaxy S24 Ultra', 'Galaxy S25', 'Galaxy Note 20', 'Galaxy Note 20 Ultra', 'Galaxy Z Flip', 'Galaxy Z Flip3', 'Galaxy Z Flip4', 'Galaxy Z Flip5', 'Galaxy Z Fold2', 'Galaxy Z Fold3', 'Galaxy Z Fold4', 'Galaxy Z Fold5' ),
	'Google'   => array( 'Pixel 3', 'Pixel 3 XL', 'Pixel 3a', 'Pixel 3a XL', 'Pixel 4', 'Pixel 4 XL', 'Pixel 4a', 'Pixel 5', 'Pixel 5a', 'Pixel 6', 'Pixel 6 Pro', 'Pixel 6a', 'Pixel 7', 'Pixel 7 Pro', 'Pixel 7a', 'Pixel 8', 'Pixel 8 Pro', 'Pixel 8a', 'Pixel 9', 'Pixel 9 Pro', 'Pixel 9 Pro XL', 'Pixel Fold' ),
	'Huawei'   => array( 'P40', 'P40 Pro', 'Mate 40 Pro', 'Pura 70 Pro' ),
	'Xiaomi'   => array( '12T Pro', '13', '13 Lite', '13T', '13T Pro', '14', '14T', '14T Pro' ),
	'Oppo'     => array( 'Find X3 Pro', 'Find X5', 'Find X5 Pro', 'Reno 5A', 'Reno 6 Pro 5G', 'Find N2 Flip' ),
	'Motorola' => array( 'Razr (2019)', 'Razr 5G', 'Razr 40', 'Razr 40 Ultra', 'Edge 40 Pro' ),
	'Sony'     => array( 'Xperia 10 III Lite', 'Xperia 10 IV', 'Xperia 1 IV', 'Xperia 5 IV' ),
);
?>
<section class="qi-section qi-compat">
	<div class="qi-wrap">
		<h2>eSIM Compatibility?</h2>
		<div class="qi-compat-card">
			<span class="qi-kicker">Check your phone</span>
			<h3>Check Your Phone Compatibility</h3>
			<p>Select your phone brand and model to confirm your device supports eSIM. Get set for instant, effortless connectivity.</p>
			<select id="qi-brand" aria-label="Phone brand">
				<option value="">Choose your brand</option>
				<?php foreach ( array_keys( $qi_phones ) as $b ) : ?><option><?php echo esc_html( $b ); ?></option><?php endforeach; ?>
			</select>
			<select id="qi-model" aria-label="Phone model" disabled><option value="">Choose your device</option></select>
			<div class="res" id="qi-compat-res" role="status"></div>
			<small>Not listed? Dial *#06# on your phone: if an EID number appears, it supports eSIM. Carrier-locked phones may need unlocking first.</small>
		</div>
	</div>
</section>
<script>
(function(){
var P=<?php echo wp_json_encode( $qi_phones ); ?>,b=document.getElementById('qi-brand'),m=document.getElementById('qi-model'),r=document.getElementById('qi-compat-res');
b.addEventListener('change',function(){m.textContent='';var o=document.createElement('option');o.value='';o.textContent='Choose your device';m.appendChild(o);
(P[b.value]||[]).forEach(function(n){var x=document.createElement('option');x.textContent=n;m.appendChild(x);});m.disabled=!b.value;r.className='res';});
m.addEventListener('change',function(){if(!m.value){r.className='res';return;}r.className='res yes';r.textContent='Good news: the '+b.value+' '+m.value+' supports eSIM.';});
})();
</script>

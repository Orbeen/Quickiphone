<?php
// Checks that the price rounding in functions.php (PHP round) and app.js (Math.round + epsilon) agree.
// Run: php tests/rounding-parity.php   (needs php and node)
$rates = array( 'gbp' => 1 / 1.35, 'eur' => 0.80, 'zar' => 14.81, 'cad' => 1.38, 'aud' => 1.38 );
$cases = array();
foreach ( $rates as $r ) { for ( $cents = 100; $cents <= 20000; $cents += 7 ) { $cases[] = array( $cents / 100, $r ); } }

$dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'qi-rounding-' . getmypid();
mkdir( $dir );
file_put_contents( "$dir/cases.json", json_encode( $cases ) );
// Same formula as app.js qiPrices().
file_put_contents( "$dir/run.js", "var c=JSON.parse(require('fs').readFileSync(process.argv[2],'utf8'));console.log(JSON.stringify(c.map(function(x){return (Math.round((x[0]*x[1]+1e-9)*100)/100).toFixed(2)})))" );
$out = json_decode( (string) shell_exec( 'node ' . escapeshellarg( "$dir/run.js" ) . ' ' . escapeshellarg( "$dir/cases.json" ) ), true );
unlink( "$dir/cases.json" ); unlink( "$dir/run.js" ); rmdir( $dir );
if ( ! is_array( $out ) || count( $out ) !== count( $cases ) ) { echo "FAIL: node did not return results\n"; exit( 2 ); }

$bad = 0;
foreach ( $cases as $i => $c ) {
	$php = number_format( round( $c[0] * $c[1] + 1e-9, 2 ), 2, '.', '' ); // same as functions.php price filter
	if ( $php !== $out[ $i ] ) { $bad++; if ( $bad < 6 ) { echo "MISMATCH {$c[0]} x {$c[1]}: php $php, js {$out[$i]}\n"; } }
}
echo count( $cases ) . " cases, $bad mismatches\n";
exit( $bad ? 1 : 0 );

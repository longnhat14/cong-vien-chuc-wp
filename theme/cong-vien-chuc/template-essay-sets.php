<?php
/**
 * /de-thi-thu-tu-luan/ - Danh sách đề thi thử tự luận (23/12/2026).
 * Nhóm theo kỳ thi -> vị trí -> các đề (Đề số 1, 2, 3). Mỗi đề mở trang /de-thi-thu-tu-luan/{slug}/ (template-essay-set.php).
 * Dữ liệu: GET /api/essay-sets.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$raw    = cvc_ci_api( '/api/essay-sets', array(), null, 15, 600 );
$data   = ! empty( $raw['ok'] ) && is_array( $raw['data']['data'] ?? null ) ? (array) $raw['data']['data'] : array();
$groups = array_values( array_filter( (array) ( $data['groups'] ?? array() ), 'is_array' ) );
$total  = (int) ( $data['total'] ?? 0 );
$url    = home_url( '/de-thi-thu-tu-luan/' );
$levels = array( 'MN' => 'Mầm non', 'TH' => 'Tiểu học', 'THCS' => 'THCS' );
$fmt    = static fn ( ?string $x ): string => $x ? wp_date( 'd/m/Y', (int) strtotime( $x ) ) : '';
$prov_s = static fn ( ?string $p ): string => trim( (string) preg_replace( '/^(Tỉnh|Thành phố)\s+/u', '', (string) $p ) );
$ucf    = static fn ( string $s ): string => mb_strtoupper( mb_substr( $s, 0, 1 ) ) . mb_substr( $s, 1 );

$n_pos  = 0;
$provs  = array();
$lv_has = array();
foreach ( $groups as $g ) {
	$n_pos += count( (array) ( $g['positions'] ?? array() ) );
	$p      = $prov_s( $g['recruitment']['province'] ?? '' );
	if ( '' !== $p ) {
		$provs[ $p ] = true;
	}
	foreach ( (array) ( $g['positions'] ?? array() ) as $pos ) {
		$lv_has[ (string) ( $pos['level'] ?? '' ) ] = true;
	}
}
ksort( $provs );

$title = 'Đề thi thử tự luận viên chức giáo viên (có dàn ý, biểu điểm)';
$desc  = $total
	? $total . ' đề thi thử tự luận cho ' . $n_pos . ' vị trí giáo viên ở ' . count( $groups ) . ' kỳ thi' . ( $provs ? ' (' . implode( ', ', array_slice( array_keys( $provs ), 0, 4 ) ) . ( count( $provs ) > 4 ? '…' : '' ) . ')' : '' ) . ', soạn theo đề cương ôn tập chính thức, có dàn ý và biểu điểm gợi ý, làm thử có tính giờ.'
	: 'Đề thi thử tự luận viên chức giáo viên theo đề cương ôn tập của từng kỳ thi, có dàn ý và biểu điểm gợi ý.';

$crumbs = array(
	array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ),
	array( 'label' => 'Đề thi thử tự luận' ),
);

cvc_seo_set_title( $title );
cvc_seo_set_description( cvc_seo_trim( $desc, 160 ) );
cvc_seo_set_canonical( $url );
if ( ! $groups ) {
	cvc_seo_set_noindex();
	if ( empty( $raw['ok'] ) ) {
		status_header( 503 );
		header( 'Retry-After: 600' );
	}
}
cvc_seo_add_breadcrumb_jsonld( array_map( static fn ( $c ) => $c + array( 'url' => $url ), $crumbs ) );
if ( $groups ) {
	$items = array();
	$i     = 0;
	foreach ( $groups as $g ) {
		foreach ( (array) ( $g['positions'] ?? array() ) as $pos ) {
			foreach ( (array) ( $pos['sets'] ?? array() ) as $s ) {
				$items[] = array( '@type' => 'ListItem', 'position' => ++$i, 'url' => cvc_essay_set_url( (string) $s['slug'] ), 'name' => (string) ( $s['seo_title'] ?? '' ) );
			}
		}
	}
	cvc_seo_add_json_ld( array( '@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $title, 'numberOfItems' => count( $items ), 'itemListElement' => array_slice( $items, 0, 200 ) ) );
}

get_header();
?>
<main id="main" class="pds esl">
	<div class="pds-wrap">
		<?php cvc_render_breadcrumbs( $crumbs ); ?>

		<header class="esl-head">
			<p class="pds-eyebrow">ĐỀ THI THỬ TỰ LUẬN · VIÊN CHỨC GIÁO VIÊN</p>
			<h1>Đề thi thử tự luận theo từng kỳ thi</h1>
			<p class="esl-lead"><?php echo esc_html( $desc ); ?></p>
			<?php if ( $total ) : ?>
				<ul class="esl-facts">
					<li><b><?php echo (int) $total + (int) ( $data['exam_only'] ?? 0 ); ?></b><span>đề</span></li>
					<li><b><?php echo (int) $n_pos; ?></b><span>vị trí</span></li>
					<li><b><?php echo (int) count( $groups ); ?></b><span>kỳ thi</span></li>
				</ul>
			<?php endif; ?>
			<p class="esl-note"><b>Cách dùng:</b> chọn đúng kỳ thi và vị trí của bạn, mở đề và tự viết bài trong đúng thời gian thi, sau đó mới mở dàn ý để tự chấm theo biểu điểm. Muốn được chấm từng câu, bấm "Vào phòng thi" ngay trong trang đề. Đây là đề luyện tập do Công Viên Chức soạn theo đề cương ôn tập, không phải đề chính thức của Hội đồng.</p>
		</header>

		<?php if ( ! $groups ) : ?>
			<section class="pds-box">
				<h2>Danh sách đề đang tạm thời chưa tải được</h2>
				<p>Bạn thử tải lại trang sau ít phút, hoặc xem <a href="<?php echo esc_url( home_url( '/tuyen-dung/' ) ); ?>">tin tuyển dụng</a>: trang của từng kỳ thi có sẵn đề tự luận của kỳ đó.</p>
			</section>
		<?php else : ?>
			<div class="esl-filter pds-box" role="search">
				<label for="esl-q">Tìm theo tỉnh, đơn vị hoặc vị trí</label>
				<input id="esl-q" type="search" placeholder="VD: Quảng Ngãi, Tiếng Anh, mầm non…" autocomplete="off">
				<div class="esl-chips" role="group" aria-label="Cấp học">
					<button type="button" class="esl-chip is-on" data-lv="" aria-pressed="true">Tất cả</button>
					<?php foreach ( $levels as $k => $v ) : ?>
						<?php if ( isset( $lv_has[ $k ] ) ) : ?>
							<button type="button" class="esl-chip" data-lv="<?php echo esc_attr( $k ); ?>" aria-pressed="false"><?php echo esc_html( $v ); ?></button>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
				<p class="esl-count" id="esl-count" aria-live="polite"></p>
			</div>

			<div class="esl-list">
				<?php foreach ( $groups as $g ) : ?>
					<?php
					$rec   = (array) ( $g['recruitment'] ?? array() );
					$prov  = $prov_s( $rec['province'] ?? '' );
					$rurl  = ! empty( $rec['slug'] ) ? cvc_recruitment_url( (string) $rec['slug'] ) : '';
					$gname = (string) ( $rec['title'] ?? '' );
					$dl    = $fmt( $rec['deadline'] ?? null );
					?>
					<section class="pds-box esl-group" data-text="<?php echo esc_attr( mb_strtolower( $gname . ' ' . $prov ) ); ?>">
						<h2 class="esl-gtitle">
							<?php if ( '' !== $rurl ) : ?>
								<a href="<?php echo esc_url( $rurl ); ?>"><?php echo esc_html( '' !== $gname ? $gname : 'Kỳ thi' ); ?></a>
							<?php else : ?>
								<?php echo esc_html( '' !== $gname ? $gname : 'Kỳ thi' ); ?>
							<?php endif; ?>
						</h2>
						<p class="esl-gmeta">
							<?php
							$meta = array_filter( array( $prov, ! empty( $g['year'] ) ? 'Năm ' . (int) $g['year'] : '', '' !== $dl ? 'Hạn nộp hồ sơ ' . $dl : '' ) );
							echo esc_html( implode( ' · ', $meta ) );
							?>
						</p>
						<ul class="esl-pos">
							<?php foreach ( (array) ( $g['positions'] ?? array() ) as $pos ) : ?>
								<?php
								$lv   = (string) ( $pos['level'] ?? '' );
								$sets = array_values( array_filter( (array) ( $pos['sets'] ?? array() ), 'is_array' ) );
								$plab = $ucf( (string) ( $pos['label'] ?? '' ) );
								$info = array_filter( array( $levels[ $lv ] ?? '', ! empty( $pos['minutes'] ) ? (int) $pos['minutes'] . ' phút' : '', ! empty( $pos['max_score'] ) ? (int) $pos['max_score'] . ' điểm' : '' ) );
								?>
								<li class="esl-row" data-lv="<?php echo esc_attr( $lv ); ?>" data-text="<?php echo esc_attr( mb_strtolower( $plab . ' ' . ( $levels[ $lv ] ?? '' ) ) ); ?>">
									<div class="esl-pname"><b><?php echo esc_html( $plab ); ?></b><?php if ( $info ) : ?><span><?php echo esc_html( implode( ' · ', $info ) ); ?></span><?php endif; ?></div>
									<div class="esl-sets">
										<?php foreach ( $sets as $j => $s ) : ?>
											<a class="esl-set" href="<?php echo esc_url( cvc_essay_set_url( (string) $s['slug'] ) ); ?>" title="<?php echo esc_attr( (string) ( $s['seo_title'] ?? '' ) ); ?>">Đề số <?php echo (int) ( $s['variant'] ?? ( $j + 1 ) ); ?></a>
										<?php endforeach; ?>
										<?php if ( ! empty( $pos['more'] ) && ! empty( $sets[0]['slug'] ) ) : ?>
											<a class="esl-set esl-more-set" href="<?php echo esc_url( cvc_ee_url( (string) $sets[0]['slug'] ) ); ?>">+<?php echo (int) $pos['more']; ?> đề trong phòng thi</a>
										<?php endif; ?>
									</div>
								</li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endforeach; ?>
				<p class="esl-empty pds-box" id="esl-empty" hidden>Không có đề khớp. Thử bỏ bớt từ khóa hoặc chọn "Tất cả".</p>
			</div>

			<section class="pds-box esl-more">
				<h2>Ôn thêm cho bài thi viết</h2>
				<ul>
					<li><a href="<?php echo esc_url( home_url( '/lo-trinh-on-thi-viet/' ) ); ?>">Lộ trình ôn thi viết 21 ngày</a></li>
					<li><a href="<?php echo esc_url( home_url( '/tinh-huong-su-pham/' ) ); ?>">Kho tình huống sư phạm theo cấp học</a></li>
					<li><a href="<?php echo esc_url( home_url( '/bai-mau-cham/' ) ); ?>">Bài mẫu có chú giải cách chấm</a></li>
					<li><a href="<?php echo esc_url( home_url( '/phong-tap-giang/' ) ); ?>">Phòng tập giảng (thi thực hành vòng 2)</a></li>
				</ul>
			</section>
		<?php endif; ?>
	</div>
</main>
<style>
.esl-head{padding:22px 24px;border-radius:18px;background:linear-gradient(110deg,#0f2a4a,#173c66 65%,#1d4a78);color:#fff;margin-bottom:16px}
.esl-head .pds-eyebrow{color:#e7c98f}
.esl-head h1{margin:4px 0 8px;color:#fff;font-size:28px;line-height:1.25;text-wrap:balance}
.esl-lead{margin:0 0 12px;color:#dbe4ef;font-size:16.5px;line-height:1.55;max-width:72ch}
.esl-facts{list-style:none;margin:0 0 12px;padding:0;display:flex;flex-wrap:wrap;gap:8px}
.esl-facts li{display:flex;align-items:baseline;gap:6px;padding:6px 12px;border-radius:999px;background:#ffffff1a}
.esl-facts b{font-size:18px;font-variant-numeric:tabular-nums}
.esl-facts span{color:#dbe4ef;font-size:14px}
.esl-note{margin:0;padding:10px 12px;border-radius:10px;background:#ffffff14;color:#eef3f9;font-size:15px;line-height:1.5}
.esl-filter{display:grid;gap:8px;margin-bottom:14px}
.esl-filter label{font-weight:700;color:#14365a}
.esl-filter input{width:100%;max-width:520px;padding:10px 12px;border:1px solid #cfd8e3;border-radius:10px;font-size:16px}
.esl-filter input:focus-visible{outline:2px solid #c9a05a;outline-offset:1px}
.esl-chips{display:flex;flex-wrap:wrap;gap:6px}
.esl-chip{padding:6px 12px;border:1px solid #cfd8e3;border-radius:999px;background:#fff;color:#14365a;font:600 14px/1.2 inherit;cursor:pointer}
.esl-chip.is-on{background:#14365a;border-color:#14365a;color:#fff}
.esl-chip:focus-visible{outline:2px solid #c9a05a;outline-offset:2px}
.esl-count{margin:0;color:#55657a;font-size:14px}
.esl-list{display:grid;gap:14px}
.esl-gtitle{margin:0 0 4px;font-size:18px;line-height:1.4}
.esl-gtitle a{color:#14365a;text-decoration:none}
.esl-gtitle a:hover{text-decoration:underline}
.esl-gmeta{margin:0 0 10px;color:#55657a;font-size:14.5px}
.esl-pos{list-style:none;margin:0;padding:0}
.esl-row{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px 16px;padding:10px 0;border-top:1px solid #efe6d2}
.esl-pname{min-width:0;flex:1 1 260px}
.esl-pname b{display:block;color:#1c2b3d;line-height:1.4}
.esl-pname span{color:#55657a;font-size:14px}
.esl-sets{display:flex;flex-wrap:wrap;gap:6px}
.esl-set{display:inline-block;padding:7px 12px;border-radius:8px;border:1px solid #c9a05a;background:#fbf7ee;color:#14365a;font-weight:700;font-size:14.5px;text-decoration:none;white-space:nowrap}
.esl-more-set{background:#14365a;border-color:#14365a;color:#fff}
.esl-set:hover,.esl-set:focus-visible{background:#14365a;border-color:#14365a;color:#fff;outline:none}
.esl-more ul{margin:0;padding-left:18px}
.esl-more li{margin:6px 0}
.esl-more a{color:#14365a}
@media (max-width:600px){.esl-head{padding:16px}.esl-head h1{font-size:22px}}
</style>
<?php if ( $groups ) : ?>
<script>
(function () {
	var q = document.getElementById('esl-q'), cnt = document.getElementById('esl-count'), empty = document.getElementById('esl-empty');
	var chips = Array.prototype.slice.call(document.querySelectorAll('.esl-chip')), lv = '';
	var groups = Array.prototype.slice.call(document.querySelectorAll('.esl-group'));
	function norm(s) { return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd'); }
	function run() {
		var words = norm(q.value).split(/\s+/).filter(Boolean), shownRows = 0, shownGroups = 0;
		groups.forEach(function (g) {
			var gt = norm(g.getAttribute('data-text')), any = false;
			g.querySelectorAll('.esl-row').forEach(function (r) {
				var t = gt + ' ' + norm(r.getAttribute('data-text'));
				var ok = (!lv || r.getAttribute('data-lv') === lv) && words.every(function (w) { return t.indexOf(w) >= 0; });
				r.hidden = !ok;
				if (ok) { any = true; shownRows++; }
			});
			g.hidden = !any;
			if (any) { shownGroups++; }
		});
		empty.hidden = shownRows > 0;
		cnt.textContent = (words.length || lv) ? shownRows + ' vị trí ở ' + shownGroups + ' kỳ thi khớp' : '';
	}
	q.addEventListener('input', run);
	chips.forEach(function (c) {
		c.addEventListener('click', function () {
			lv = c.getAttribute('data-lv') || '';
			chips.forEach(function (x) { var on = x === c; x.classList.toggle('is-on', on); x.setAttribute('aria-pressed', on ? 'true' : 'false'); });
			run();
		});
	});
})();
</script>
<?php endif; ?>
<?php
get_footer();

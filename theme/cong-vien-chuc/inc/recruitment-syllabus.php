<?php
/**
 * Noi dung on thi (dot 2) tren trang tin tuyen dung (11/12/2026):
 *  - khoi "Danh muc on tap chinh thuc da co": cau truc de, dem nguoc ngay thi, de Phan I / Phan II, van ban (Dieu khong on),
 *    do khop cua bo de du doan, ngoai ngu, "Minh co duoc mien ngoai ngu khong?";
 *  - form "Gui tai lieu on tap" (nguoi dung dang nhap; quan tri duyet).
 * Du lieu: study_plan cua API /recruitments/{slug}.
 *
 * @package CongVienChuc
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_ajax_cvc_syllabus_submit', 'cvc_ajax_syllabus_submit' );

/** Ten ngan cua chu de ngoai ngu: "Tenses (Cac thi): hien tai don..." -> "Tenses (Các thì)". */
function cvc_syl_topic_short( string $t ): string {
	$t = trim( $t );
	if ( preg_match( '/^([^:]{3,60}):/u', $t, $m ) ) {
		return trim( $m[1] );
	}
	return wp_trim_words( $t, 6, '…' );
}

/**
 * 26/12/2026 (Claude): trình bày 1 dòng nội dung ôn (đề cương, phụ lục chép nguyên văn) theo kiểu văn bản hành chính:
 *  - phần trước dấu ":" đầu tiên (ngoài ngoặc) in đậm;
 *  - các ý nhỏ "+ ..." (và "a) b) c)") sau dấu ":" xuống dòng thành danh sách riêng, mỗi ý giữ nguyên chữ, ý nhỏ cũng đậm phần trước ":".
 * Không thêm/bớt chữ nào của văn bản gốc. Trả HTML đã escape.
 */
function cvc_syl_marks( string $s ): array {
	$n     = strlen( $s );
	$depth = 0;
	$colon = -1;
	$plus  = array();
	$abc   = array();
	for ( $i = 0; $i < $n; $i++ ) {
		$c = $s[ $i ];
		if ( '(' === $c || '[' === $c ) {
			// "a)" không mở ngoặc; chỉ "(" và "[" mở.
			$depth++;
			continue;
		}
		if ( ( ')' === $c || ']' === $c ) ) {
			if ( $depth > 0 ) {
				$depth--;
			}
			continue;
		}
		if ( 0 !== $depth ) {
			continue;
		}
		$prev = $i > 0 ? $s[ $i - 1 ] : ' ';
		$next = $i + 1 < $n ? $s[ $i + 1 ] : '';
		if ( ':' === $c && $colon < 0 && ! $plus && ! $abc && ! ( ctype_digit( $prev ) && ctype_digit( $next ) ) ) {
			$colon = $i;
		} elseif ( '+' === $c && ' ' === $prev && ' ' === $next || ( '+' === $c && 0 === $i && ' ' === $next ) ) {
			$plus[] = $i;
		} elseif ( $c >= 'a' && $c <= 'h' && ')' === $next && ( 0 === $i || ( ' ' === $prev && ( 1 === $i || in_array( $s[ $i - 2 ], array( ';', ':', '.' ), true ) ) ) ) && ( $i + 2 >= $n || ' ' === $s[ $i + 2 ] ) ) {
			$abc[] = $i;
		}
	}
	return array( $colon, $plus, $abc );
}

function cvc_syl_fmt( string $t, int $lvl = 0 ): string {
	$t = trim( (string) preg_replace( '/\s+/u', ' ', $t ) );
	if ( '' === $t ) {
		return '';
	}
	list( $colon ) = cvc_syl_marks( $t );
	$head = '';
	$rest = $t;
	if ( $colon >= 2 ) {
		$h = trim( substr( $t, 0, $colon ) );
		if ( mb_strlen( $h ) <= 110 && ! preg_match( '/^(https?|www)/i', $h ) ) {
			$head = $h;
			$rest = ltrim( substr( $t, $colon + 1 ) );
		}
	}
	list( , $plus, $abc ) = cvc_syl_marks( ' ' . $rest );
	$cuts = $lvl < 2 ? ( count( $plus ) >= 1 ? $plus : ( count( $abc ) >= 2 ? $abc : array() ) ) : array();
	$out  = '' !== $head ? '<b class="rd-fh">' . esc_html( $head ) . ':</b>' . ( '' !== $rest ? ' ' : '' ) : '';
	if ( ! $cuts ) {
		return $out . esc_html( $rest );
	}
	$rest  = ' ' . $rest;
	$is_pl = $cuts === $plus;
	$intro = trim( substr( $rest, 0, $cuts[0] ) );
	$out  .= '' !== $intro ? esc_html( $intro ) : '';
	$out  .= '<ul class="rd-fsub' . ( $is_pl ? '' : ' is-abc' ) . '">';
	foreach ( $cuts as $k => $pos ) {
		$end = $cuts[ $k + 1 ] ?? strlen( $rest );
		$seg = trim( substr( $rest, $pos, $end - $pos ) );
		if ( $is_pl ) {
			$mk  = '+';
			$seg = ltrim( substr( $seg, 1 ) );
		} else {
			$mk  = substr( $seg, 0, 2 );
			$seg = ltrim( substr( $seg, 2 ) );
		}
		$out .= '<li><span class="rd-fm" aria-hidden="true">' . esc_html( $mk ) . '</span>' . cvc_syl_fmt( $seg, $lvl + 1 ) . '</li>';
	}
	return $out . '</ul>';
}

/** Dong ngay thi gan nhat (chua qua) + so ngay con lai. */
function cvc_syl_next_exam( array $dates ): ?array {
	$tz    = wp_timezone();
	$today = new DateTimeImmutable( 'today', $tz );
	$group = array();
	foreach ( $dates as $d ) {
		$ts = strtotime( (string) ( $d['date'] ?? '' ) );
		if ( ! $ts ) {
			continue;
		}
		$label             = (string) ( $d['label'] ?? 'Ngày thi' );
		$group[ $label ][] = $ts;
	}
	foreach ( $group as $label => $list ) {
		sort( $list );
		$last = new DateTimeImmutable( '@' . end( $list ) );
		if ( $last->setTimezone( $tz )->format( 'Y-m-d' ) < $today->format( 'Y-m-d' ) ) {
			continue;
		}
		$first = ( new DateTimeImmutable( '@' . $list[0] ) )->setTimezone( $tz );
		$days  = (int) $today->diff( $first )->format( '%r%a' );
		$txt   = 1 === count( $list ) ? wp_date( 'd/m/Y', $list[0] ) : implode( ', ', array_map( static fn ( $t ) => wp_date( 'd', $t ), array_slice( $list, 0, -1 ) ) ) . ' và ' . wp_date( 'd/m/Y', end( $list ) );
		return array( 'label' => $label, 'text' => $txt, 'days' => $days );
	}
	return null;
}

/**
 * 21/12/2026: kỳ thi viết tự luận / xét tuyển (VD giáo viên Quảng Ngãi 2026) - không có trắc nghiệm kiến thức chung.
 * Hiện hình thức thi đúng theo thông báo + đề cương nguyên văn theo cấp học / môn (không dùng AI, không có đề trắc nghiệm giả lập).
 */
function cvc_rd_render_essay_syllabus( array $plan, array $recruitment ): void {
	$syl   = (array) ( $plan['syllabus'] ?? array() );
	$fmt   = (array) ( $plan['exam_format'] ?? array() );
	$rules = (array) ( $plan['rules'] ?? array() );
	$parts = array_values( array_filter( (array) ( $fmt['parts'] ?? array() ), 'is_array' ) );
	$docs  = (array) ( $plan['documents'] ?? array() );
	$label = array( 'MN' => 'Giáo viên mầm non', 'TH' => 'Giáo viên tiểu học', 'THCS' => 'Giáo viên trung học cơ sở', 'THPT' => 'Giáo viên trung học phổ thông' );
	$groups = array();
	foreach ( (array) ( $plan['outline'] ?? array() ) as $sec ) {
		$pre = strtoupper( (string) strtok( (string) ( $sec['code'] ?? '' ), '.' ) );
		$key = isset( $label[ $pre ] ) ? $pre : 'X';
		$groups[ $key ][] = $sec;
	}
	$kind  = (string) ( $fmt['kind_label'] ?? 'thi viết tự luận' );
	$num   = trim( (string) preg_replace( '/^số\s+/iu', '', (string) ( $syl['notice_number'] ?? '' ) ) );
	// 25/12/2026: Hội đồng không ban hành đề cương -> khung ôn tập Công Viên Chức biên soạn theo nội dung thi trong thông báo.
	$fw    = ! empty( $fmt['framework'] );
	$pref  = ! empty( $fmt['parts_reference'] );
	$basis = $fw ? 'khung ôn tập' : 'đề cương';
	?>
	<section class="rd-card rd-syl rd-essay" id="danh-muc-on-tap" aria-labelledby="rd-essay-h">
		<div class="rd-card-head">
			<h2 id="rd-essay-h"><span class="rd-ico" aria-hidden="true">✍</span>Kỳ này <?php echo esc_html( $kind ); ?> – không có trắc nghiệm kiến thức chung</h2>
			<?php if ( ! empty( $syl['curated'] ) ) : ?><span class="rd-tag is-warn">Nguồn sưu tầm</span><?php endif; ?>
			<?php if ( $fw ) : ?><span class="rd-tag">Khung do Công Viên Chức biên soạn</span><?php endif; ?>
		</div>
		<div class="rd-card-body">
			<div class="rd-syl-facts">
				<?php if ( 'kiem_tra_phieu' === ( $fmt['round_1'] ?? '' ) ) : ?>
					<div class="rd-syl-part is-round is-soft"><small>Vòng 1</small><b>Kiểm tra Phiếu đăng ký</b><span>Không thi</span></div>
				<?php endif; ?>
				<div class="rd-syl-part is-round"><small><?php echo 'kiem_tra_phieu' === ( $fmt['round_1'] ?? '' ) ? 'Vòng 2' : 'Bài thi'; ?></small><b><?php echo esc_html( mb_strtoupper( mb_substr( $kind, 0, 1 ) ) . mb_substr( $kind, 1 ) ); ?></b><span><?php echo esc_html( trim( ( ! empty( $fmt['minutes'] ) ? (int) $fmt['minutes'] . ' phút' : '' ) . ( ! empty( $fmt['max_score'] ) ? ' · ' . (int) $fmt['max_score'] . ' điểm' : '' ), ' ·' ) ); ?></span></div>
				<?php foreach ( $parts as $i => $p ) : ?>
					<div class="rd-syl-part is-part<?php echo $pref ? ' is-ref' : ''; ?>"<?php echo ! empty( $p['points'] ) && ! empty( $fmt['max_score'] ) ? ' style="--pct:' . (int) round( 100 * (int) $p['points'] / max( 1, (int) $fmt['max_score'] ) ) . '%"' : ''; ?>><small><?php echo $pref ? 'Tham khảo · ' : ''; ?>Phần <?php echo esc_html( array( 'I', 'II', 'III', 'IV', 'V' )[ $i ] ?? (string) ( $i + 1 ) ); ?></small><b><?php echo esc_html( (string) $p['name'] ); ?></b><span><?php echo ! empty( $p['points'] ) ? esc_html( (int) $p['points'] . ' điểm' ) : ''; ?></span></div>
				<?php endforeach; ?>
			</div>
			<?php if ( $pref && ! empty( $fmt['parts_note'] ) ) : ?><p class="rd-small rd-muted"><b>Lưu ý:</b> <?php echo esc_html( (string) $fmt['parts_note'] ); ?></p><?php endif; ?>
			<?php if ( ! empty( $fmt['scope'] ) ) : ?><p class="rd-small"><b>Nội dung thi vòng 2 (theo thông báo):</b> <?php echo esc_html( rtrim( (string) $fmt['scope'], '.' ) . '.' ); ?></p><?php endif; ?>
			<?php if ( ! empty( $fmt['pass_rule'] ) ) : ?><p class="rd-small rd-muted">Điểm đạt: <?php echo esc_html( (string) $fmt['pass_rule'] ); ?></p><?php elseif ( ! empty( $rules['round_2'] ) ) : ?><p class="rd-small rd-muted"><?php echo esc_html( (string) $rules['round_2'] ); ?></p><?php endif; ?>
			<p class="rd-small rd-muted">
				<?php
				$src = 'Theo ' . ( '' !== $num ? 'văn bản số ' . $num : 'thông báo của Hội đồng tuyển dụng' );
				if ( ! empty( $syl['issued_date'] ) ) {
					$src .= ' ngày ' . wp_date( 'd/m/Y', strtotime( (string) $syl['issued_date'] ) );
				}
				echo esc_html( $fw
					? $src . '. Hội đồng không ban hành đề cương ôn tập. Khung dưới đây do Công Viên Chức biên soạn theo nội dung thi ghi trong thông báo và chương trình giáo dục hiện hành – để định hướng ôn, không phải đề cương của Hội đồng.'
					: $src . '. Nội dung ôn dưới đây chép nguyên văn từ đề cương, chia theo cấp học và môn.' );
				?>
				<?php if ( ! empty( $syl['source_url'] ) ) : ?> <a href="<?php echo esc_url( (string) $syl['source_url'] ); ?>" target="_blank" rel="noopener nofollow">Văn bản gốc ↗</a><?php endif; ?>
			</p>

			<?php if ( ! empty( $fmt['round_1_guide'] ) && is_array( $fmt['round_1_guide'] ) ) { cvc_rd_render_round1_guide( (array) $fmt['round_1_guide'], ! empty( $recruitment['is_open'] ) ); } ?>

			<?php if ( $groups ) : ?>
				<div class="rd-block">
					<h3><?php echo $fw ? 'Khung ôn tập vòng 2 theo cấp học và môn' : 'Nội dung ôn theo cấp học và môn'; ?></h3>
					<?php $first = true; foreach ( $groups as $g => $secs ) : ?>
						<details class="rd-essay-lv"<?php echo $first ? ' open' : ''; ?>>
							<summary><b><?php echo esc_html( $label[ $g ] ?? 'Nội dung khác' ); ?></b> <span class="rd-muted rd-small">· <?php echo (int) count( $secs ); ?> mục</span></summary>
							<?php foreach ( $secs as $sec ) : ?>
								<div class="rd-essay-sec">
									<h4><?php echo esc_html( trim( (string) preg_replace( '/^(Trung học cơ sở|Tiểu học|Mầm non|Giáo viên mầm non)\s*[–-]\s*/u', '', (string) $sec['title'] ) ) ); ?></h4>
									<ul class="rd-vb"><?php foreach ( (array) $sec['items'] as $it ) : ?><li><?php echo cvc_syl_fmt( (string) $it ); // phpcs:ignore WordPress.Security.EscapeOutput -- đã escape trong hàm ?></li><?php endforeach; ?></ul>
								</div>
							<?php endforeach; ?>
						</details>
						<?php $first = false; ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php
			// 25/12/2026: gộp theo vị trí – mỗi vị trí 1 ô, các đề số 1–3 (công khai) là nút nhỏ; đề số 4+ chỉ dùng trong phòng thi.
			$esets  = array();
			$es_cnt = 0;
			foreach ( (array) ( $plan['essay_sets'] ?? array() ) as $es ) {
				$v = (int) ( $es['variant'] ?? 1 );
				// 28/12/2026 (anh Nhật, cấu trúc chuẩn tab Ôn thi): hiện ĐỦ 10 đề mỗi vị trí; đề 4+ là ô khóa "đề luyện thêm, mở khi có Vé" (như bảng vòng 2 của tin có hub).
				if ( empty( $es['slug'] ) ) {
					continue;
				}
				$lv = (string) ( $es['level'] ?? 'X' );
				$tc = (string) ( $es['target_code'] ?? $es['slug'] );
				$esets[ $lv ][ $tc ]['first'] ??= $es;
				$esets[ $lv ][ $tc ]['sets'][ $v ] = $es;
				$es_cnt++;
			}
			?>
			<?php
			// 29/12/2026: nút sách đọc thử cạnh tên từng vị trí (tin thi viết tự luận).
			$es_books = function_exists( 'cvc_ts_books' ) ? (array) ( cvc_ts_books( (int) ( $recruitment['id'] ?? 0 ) )['books'] ?? array() ) : array();
			if ( $es_books && function_exists( 'cvc_ts_preview_dialog' ) ) {
				add_action( 'wp_footer', 'cvc_ts_preview_dialog', 4 );
			}
			?>
			<?php if ( $esets ) : ?>
				<div class="rd-block rd-esets" id="de-tu-luan-mau">
					<h3>Đề thi thử tự luận của tất cả vị trí (<?php echo (int) $es_cnt; ?> đề)</h3>
					<p class="rd-small rd-muted"><?php if ( $pref ) : ?>Mỗi vị trí có các đề 180 phút theo cấu trúc tham khảo<?php echo $parts ? ' (' . esc_html( implode( ' + ', array_map( static fn ( $p ) => (int) ( $p['points'] ?? 0 ) . 'đ', $parts ) ) ) . ')' : ''; ?>, chỉ hỏi trong phạm vi khung ôn tập ở trên.<?php else : ?>Mỗi vị trí có các đề đúng cấu trúc của kỳ này<?php echo $parts ? ' (' . esc_html( implode( ' + ', array_map( static fn ( $p ) => (int) ( $p['points'] ?? 0 ) . 'đ', $parts ) ) ) . ')' : ''; ?> và chỉ hỏi trong phạm vi đề cương.<?php endif; ?> Đề do Công Viên Chức biên soạn, đã qua kiểm tra – là đề luyện tập, không phải đề chính thức.</p>
					<p class="rd-small rd-muted">Bấm số để mở đề. Đề 1–3 xem trọn đề, dàn ý, biểu điểm; ô viền vàng (đề 4 trở đi) là đề luyện thêm, mở khi có Vé ôn thi của vị trí.</p>
					<?php foreach ( $esets as $lv => $list ) : ?>
						<p class="rd-esets-lv"><b><?php echo esc_html( $label[ $lv ] ?? 'Vị trí khác' ); ?></b></p>
						<div class="rd-linkgrid">
							<?php foreach ( $list as $grp ) : ?>
								<?php
								$es = (array) $grp['first'];
								if ( ! function_exists( 'cvc_essay_set_url' ) ) { continue; }
								ksort( $grp['sets'] );
								$es_name = str_starts_with( (string) ( $es['target_title'] ?? '' ), 'Dạy các môn' ) ? 'Các môn văn hóa (cơ bản)' : (string) preg_replace( '/^Môn\s+/u', '', (string) ( $es['target_title'] ?? '' ) );
								?>
								<div class="rd-eset"><div class="rd-eset-t"><a href="<?php echo esc_url( cvc_essay_set_url( (string) $es['slug'] ) ); ?>"><b><?php echo esc_html( $es_name ); ?></b><small>Đề + dàn ý + biểu điểm</small></a><?php echo $es_books && function_exists( 'cvc_ts_book_for' ) ? cvc_ts_book_btn( cvc_ts_book_for( $es_books, (string) ( $es['target_title'] ?? '' ) . ' ' . (string) ( $es['position_label'] ?? '' ), (string) $lv, 2 ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
									<?php
									$es_chips = array();
									foreach ( $grp['sets'] as $v => $x ) {
										$es_chips[] = array(
											'u'    => cvc_essay_set_url( (string) $x['slug'] ),
											't'    => $es_name . ' – đề ' . $v . ( $v > 3 ? ' (đề luyện thêm, mở khi có Vé)' : ' – có dàn ý, biểu điểm' ),
											'n'    => (int) $v,
											'attr' => $v > 3 ? 'class="is-lock"' : '',
										);
									}
									echo function_exists( 'cvc_rd_exam_chips' ) ? cvc_rd_exam_chips( $es_chips ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- đã escape trong hàm
									?>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>
					<?php if ( function_exists( 'cvc_tc_url' ) ) : ?>
						<p class="rd-small" style="margin-top:10px">Ôn thêm: <a href="<?php echo esc_url( cvc_tc_url() ); ?>">kho tình huống sư phạm theo chủ đề</a> (phần tình huống thường 20 điểm) · <a href="<?php echo esc_url( cvc_tc_url() . '#khung' ); ?>">khung trả lời phần nghiệp vụ</a></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="rd-block rd-essay-tip">
				<h3>Ôn cho bài tự luận thế nào</h3>
				<ul>
					<li>Tập viết trọn một bài trong đúng thời gian thi<?php echo ! empty( $fmt['minutes'] ) ? ' (' . (int) $fmt['minutes'] . ' phút)' : ''; ?>, chia thời gian theo điểm từng phần<?php echo $parts ? ' (' . esc_html( implode( ' / ', array_map( static fn ( $p ) => ! empty( $p['points'] ) ? (int) $p['points'] : '?', $parts ) ) ) . ' điểm)' : ''; ?>.</li>
					<li><?php echo $fw ? 'Phần chuyên môn: nắm chắc mục tiêu, yêu cầu cần đạt và nội dung chương trình môn mình dự tuyển; luyện giải bài, xây đáp án theo trình độ học sinh và thiết kế hoạt động dạy học.' : 'Phần chuyên môn bám đúng lớp, chủ đề ghi trong đề cương của môn mình dự tuyển – không ôn tràn cả chương trình.'; ?></li>
					<li>Phần tình huống sư phạm: luyện theo khung nhận diện vấn đề → nguyên nhân → cách xử lý → căn cứ quy định của ngành.</li>
				</ul>
				<p class="rd-small rd-muted">Đề trắc nghiệm trên Công Viên Chức (nếu có ở trang này) chỉ để ôn kiến thức nền về quy định ngành, không phải dạng đề của kỳ thi này.</p>
			</div>

			<?php if ( $docs ) : ?>
				<?php
				$docs_on  = array_values( array_filter( $docs, static fn ( $d ) => ! empty( $d['slug'] ) ) );
				$docs_off = array_values( array_filter( $docs, static fn ( $d ) => empty( $d['slug'] ) ) );
				?>
				<div class="rd-block">
					<h3>Văn bản cần đọc theo <?php echo esc_html( $basis ); ?> (<?php echo (int) count( $docs ); ?>)</h3>
					<?php if ( $docs_on ) : ?>
						<p class="rd-small rd-muted">Đọc toàn văn ngay trên Công Viên Chức:</p>
						<div class="rd-linkgrid">
							<?php foreach ( $docs_on as $d ) : ?>
								<a href="<?php echo esc_url( cvc_legal_document_url( (string) $d['slug'] ) ); ?>"><b><?php echo esc_html( (string) $d['number'] ); ?></b><small><?php echo esc_html( mb_strimwidth( (string) $d['title'], 0, 110, '…' ) ); ?></small></a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					<?php if ( $docs_off ) : ?>
						<p class="rd-small rd-muted">Chưa có toàn văn trên Công Viên Chức – tìm bản gốc ở trường hoặc phòng/sở giáo dục:</p>
						<ul class="rd-essay-docs-off">
							<?php foreach ( $docs_off as $d ) : ?>
								<li><b><?php echo esc_html( (string) $d['number'] ); ?></b> – <?php echo esc_html( mb_strimwidth( (string) preg_replace( '/^.*?(?:\/|năm\s)(?:19|20)\d{2}\s+(?:của\s+)?/u', '', (string) $d['title'] ) ?: (string) $d['title'], 0, 140, '…' ) ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</section>
	<style>
	.rd-essay-lv{border-top:1px solid #e6e9ef;padding:8px 0}
	.rd-essay-lv summary{cursor:pointer;padding:4px 0}
	.rd-essay-sec{margin:8px 0 10px 4px}
	.rd-essay-sec h4{margin:0 0 4px;font-size:15px}
	.rd-essay-sec ul,.rd-essay-tip ul{margin:0;padding-left:20px}
	.rd-essay-sec li,.rd-essay-tip li{margin:3px 0;line-height:1.5}
	.rd-essay-docs-off{margin:4px 0 0;padding-left:20px}
	.rd-esets-lv{margin:12px 0 4px}
	.rd-essay-docs-off li{margin:3px 0;line-height:1.5}
	.rd-syl-part.is-ref{border-style:dashed}
	.rd-eset{display:flex;flex-direction:column;gap:6px}
	.rd-eset-n{display:flex;gap:6px;flex-wrap:wrap}
	.rd-eset-n a{font-size:13px;padding:2px 10px;border:1px solid #d6dde6;border-radius:999px;text-decoration:none;min-height:0}
	</style>
	<?php
}

/**
 * 25/12/2026: hồ sơ vòng 1 cho kỳ xét tuyển (vòng 1 kiểm tra Phiếu): điều kiện chung, trình độ theo vị trí, nguyên tắc trình độ,
 * nguyện vọng, nộp Phiếu, người không được dự tuyển, điểm ưu tiên (tự kiểm tra: chỉ cộng mức cao nhất). Nội dung chép từ thông báo (API).
 */
function cvc_rd_render_round1_guide( array $g, bool $is_open = true ): void {
	$op = $is_open ? ' open' : ''; // 26/12/2026 (Claude): hết hạn nộp Phiếu -> các mục thu gọn (trang ngắn hơn)
	$pri  = array_values( array_filter( (array) ( $g['priority'] ?? array() ), static fn ( $p ) => is_array( $p ) && isset( $p['points'] ) ) );
	$fmtp = static fn ( $v ) => str_replace( '.', ',', (string) ( 0.0 === fmod( (float) $v, 1.0 ) ? (int) $v : (float) $v ) );
	?>
	<div class="rd-block rd-r1g" id="ho-so-vong-1">
		<h3>Chuẩn bị hồ sơ vòng 1 – tự kiểm tra trước khi nộp Phiếu</h3>
		<p class="rd-small rd-muted">Vòng 1 không thi: Hội đồng kiểm tra điều kiện, tiêu chuẩn ghi trong Phiếu đăng ký. Phiếu sai điều kiện hoặc thiếu thông tin là mất quyền dự vòng 2.<?php echo ! empty( $g['basis'] ) ? ' Căn cứ: ' . esc_html( (string) $g['basis'] ) . '.' : ''; ?></p>
		<?php if ( ! empty( $g['deadline_note'] ) ) : ?><p class="rd-small"><b>Thời hạn:</b> <?php echo esc_html( (string) $g['deadline_note'] ); ?></p><?php endif; ?>
		<?php if ( ! empty( $g['general'] ) ) : ?>
			<details class="rd-r1g-d"<?php echo $op; ?>><summary><b>Điều kiện chung</b></summary>
				<ul class="rd-r1g-check"><?php foreach ( (array) $g['general'] as $i => $t ) : ?><li><label><input type="checkbox" id="r1g-gen-<?php echo (int) $i; ?>"> <?php echo esc_html( (string) $t ); ?></label></li><?php endforeach; ?></ul>
			</details>
		<?php endif; ?>
		<?php if ( ! empty( $g['positions'] ) ) : ?>
			<details class="rd-r1g-d"<?php echo $op; ?>><summary><b>Trình độ theo vị trí</b></summary>
				<div class="rd-r1g-tbl"><table><thead><tr><th>Vị trí</th><th>Văn bằng, chứng chỉ cần có</th></tr></thead><tbody>
					<?php foreach ( (array) $g['positions'] as $p ) : ?>
						<tr><td><?php echo esc_html( (string) ( $p['name'] ?? '' ) ); ?><?php echo ! empty( $p['college'] ) ? ' <small class="rd-r1g-cd">từ cao đẳng *</small>' : ''; ?></td><td><?php echo esc_html( (string) ( $p['degree'] ?? '' ) ); ?></td></tr>
					<?php endforeach; ?>
				</tbody></table></div>
				<?php if ( ! empty( $g['degree_rule'] ) ) : ?><p class="rd-small"><b>* Nguyên tắc trình độ của xã:</b> <?php echo esc_html( (string) $g['degree_rule'] ); ?></p><?php endif; ?>
			</details>
		<?php endif; ?>
		<?php if ( ! empty( $g['wishes'] ) || ! empty( $g['submit'] ) ) : ?>
			<details class="rd-r1g-d"><summary><b>Nguyện vọng và cách nộp Phiếu</b></summary>
				<?php if ( ! empty( $g['wishes'] ) ) : ?><p class="rd-small"><?php echo esc_html( (string) $g['wishes'] ); ?></p><?php endif; ?>
				<?php if ( ! empty( $g['submit'] ) ) : ?><ul><?php foreach ( (array) $g['submit'] as $t ) : ?><li><?php echo esc_html( (string) $t ); ?></li><?php endforeach; ?></ul><?php endif; ?>
			</details>
		<?php endif; ?>
		<?php if ( ! empty( $g['excluded'] ) ) : ?>
			<details class="rd-r1g-d"><summary><b>Người không được đăng ký dự tuyển</b></summary>
				<ul><?php foreach ( (array) $g['excluded'] as $t ) : ?><li><?php echo esc_html( (string) $t ); ?></li><?php endforeach; ?></ul>
			</details>
		<?php endif; ?>
		<?php if ( $pri ) : ?>
			<details class="rd-r1g-d"<?php echo $op; ?>><summary><b>Điểm ưu tiên cộng vào vòng 2 – bạn được cộng bao nhiêu?</b></summary>
				<p class="rd-small rd-muted">Đánh dấu các diện bạn thuộc. Thuộc nhiều diện chỉ được cộng mức cao nhất.</p>
				<ul class="rd-r1g-check rd-r1g-pri">
					<?php foreach ( $pri as $i => $p ) : ?>
						<li><label><input type="checkbox" id="r1g-pri-<?php echo (int) $i; ?>" data-pts="<?php echo esc_attr( (string) (float) $p['points'] ); ?>"> <b>+<?php echo esc_html( $fmtp( $p['points'] ) ); ?></b> <?php echo esc_html( (string) ( $p['who'] ?? '' ) ); ?></label></li>
					<?php endforeach; ?>
				</ul>
				<p class="rd-r1g-out" aria-live="polite">Bạn được cộng: <b data-r1g-out>0</b> điểm vào kết quả vòng 2.</p>
				<?php if ( ! empty( $g['priority_note'] ) ) : ?><p class="rd-small rd-muted"><?php echo esc_html( (string) $g['priority_note'] ); ?></p><?php endif; ?>
				<?php if ( ! empty( $g['tie_break'] ) ) : ?><p class="rd-small rd-muted"><?php echo esc_html( (string) $g['tie_break'] ); ?></p><?php endif; ?>
			</details>
		<?php endif; ?>
		<p class="rd-small rd-muted">Phần này chép lại từ thông báo để bạn tự soát. Điểm nào chưa rõ, hỏi trực tiếp Hội đồng tuyển dụng – thông báo gốc ở mục "Văn bản của đợt tuyển".</p>
	</div>
	<style>
	.rd-r1g-d{border-top:1px solid #e6e9ef;padding:8px 0}
	.rd-r1g-d summary{cursor:pointer;padding:4px 0}
	.rd-r1g-d ul{margin:4px 0;padding-left:20px}
	.rd-r1g-d li{margin:4px 0;line-height:1.5}
	.rd-r1g-d ul.rd-r1g-check{list-style:none;padding-left:0}
	.rd-r1g-check input{margin-right:6px;vertical-align:-2px}
	.rd-r1g-tbl{overflow-x:auto}
	.rd-r1g-tbl table{border-collapse:collapse;width:100%;font-size:14px}
	.rd-r1g-tbl th,.rd-r1g-tbl td{border:1px solid #e6e9ef;padding:8px;text-align:left;vertical-align:top;line-height:1.45}
	.rd-r1g-tbl th{background:#f6f8fb}
	.rd-r1g-cd{display:inline-block;margin-left:4px;color:#8a5a00}
	.rd-r1g-out{margin:6px 0;font-size:15px}
	.rd-r1g-out b{font-size:18px;font-variant-numeric:tabular-nums}
	</style>
	<script>
	(function(){var box=document.getElementById('ho-so-vong-1');if(!box){return;}var out=box.querySelector('[data-r1g-out]');
	box.addEventListener('change',function(e){if(!e.target.matches('.rd-r1g-pri input')){return;}var m=0;box.querySelectorAll('.rd-r1g-pri input:checked').forEach(function(i){m=Math.max(m,parseFloat(i.getAttribute('data-pts'))||0);});out.textContent=String(m).replace('.',',');});})();
	</script>
	<?php
}

function cvc_rd_render_official_syllabus( array $plan, array $recruitment ): void {
	$syl    = (array) ( $plan['syllabus'] ?? array() );
	$fmt    = (array) ( $plan['exam_format'] ?? array() );
	$r1     = (array) ( $plan['round_1'] ?? array() );
	$lang   = is_array( $plan['language'] ?? null ) ? $plan['language'] : null;
	$match  = is_array( $plan['match'] ?? null ) ? $plan['match'] : null;
	$rules  = (array) ( $plan['rules'] ?? array() );
	$parts  = (array) ( $fmt['parts'] ?? array() );
	$next   = cvc_syl_next_exam( (array) ( $fmt['exam_dates'] ?? array() ) );
	// 26/12/2026: danh mục chưa ghi ngày thi nhưng Lịch trình của tin có -> đếm ngược theo Lịch trình, ghi rõ nguồn.
	if ( ! $next && empty( $fmt['exam_dates'] ) && 'plan' === ( $GLOBALS['cvc_rd_dates']['src'] ?? '' ) ) {
		$sch = array();
		foreach ( array( 1 => 'Vòng 1', 2 => 'Vòng 2' ) as $rn => $rl ) {
			foreach ( (array) ( $GLOBALS['cvc_rd_dates'][ $rn ] ?? array() ) as $d ) {
				$sch[] = array( 'date' => $d, 'label' => $rl . ' (theo Lịch trình của tin)' );
			}
		}
		$next = cvc_syl_next_exam( $sch );
	}
	$docs   = (array) ( $r1['documents'] ?? array() );
	$exams1 = (array) ( $r1['exams'] ?? array() );
	$exams2 = $lang ? (array) ( $lang['exams'] ?? array() ) : array();
	$exempt = (array) ( $fmt['exemptions'] ?? array() );
	$rid    = (int) ( $recruitment['id'] ?? 0 );
	$full   = (array) ( $plan['full_exams'] ?? array() );
	// 12/12/2026: tin đã thay đề dự đoán bằng đề bám sát danh mục -> có bộ PDF nhóm 'danh-muc'; đề 2 phần là đề chính.
	$sets     = function_exists( 'cvc_pdf_set_slugs_for_recruitment' ) ? cvc_pdf_set_slugs_for_recruitment( $rid ) : array();
	$dm_sets  = array_filter( $sets, static fn ( $k ) => 0 === strpos( (string) $k, 'danh-muc' ), ARRAY_FILTER_USE_KEY );
	$repl     = (bool) $dm_sets;
	$has_pos  = ! empty( $r1['positions'] );
	$main_n   = $full ? count( $full ) : count( $exams1 );
	$render_full = static function () use ( $full ): void {
		?>
			<?php if ( $full ) : ?>
				<div class="rd-block">
					<h3>Thi thử 2 phần liền nhau <span class="rd-tag is-ok">Như thi thật</span> <small class="rd-muted"><?php echo esc_html( cvc_rd_exam_count_line( (array) $full ) ); ?></small></h3>
					<p class="rd-small rd-muted">Làm Phần I và Phần II trong một lượt, một đồng hồ. Kết quả chấm riêng từng phần – mỗi phần cần đúng từ 50% số câu mới đạt.</p>
					<?php echo cvc_rd_exam_tiles( (array) $full, '', static fn ( $e ) => (string) preg_replace( '/\s·\s[^·]*$/u', '', (string) ( $e['title'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- 27/12/2026: ô đề chung ?>
				</div>
			<?php endif; ?>
		<?php
	};
	?>
	<section class="rd-card rd-syl" id="danh-muc-on-tap" aria-labelledby="rd-syl-h">
		<div class="rd-card-head">
			<h2 id="rd-syl-h"><span class="rd-ico" aria-hidden="true">◎</span>Danh mục ôn tập chính thức đã có</h2>
			<?php if ( ! empty( $syl['curated'] ) ) : ?><span class="rd-tag is-warn" title="Tài liệu do Công Viên Chức sưu tầm (ảnh chụp / bản gửi), chưa có đường dẫn cổng thông tin chính thức. Hãy đối chiếu với văn bản của Hội đồng tuyển dụng.">Nguồn sưu tầm</span><?php endif; ?>
		</div>
		<div class="rd-card-body">
			<p class="rd-muted">
				<?php
				$num = trim( (string) preg_replace( '/^số\s+/iu', '', (string) ( $syl['notice_number'] ?? '' ) ) );
				$src = 'Theo ' . ( '' !== $num ? 'văn bản số ' . $num : 'danh mục của Hội đồng tuyển dụng' );
				if ( ! empty( $syl['issued_date'] ) ) {
					$src .= ' ngày ' . wp_date( 'd/m/Y', strtotime( (string) $syl['issued_date'] ) );
				}
				echo esc_html( $src . '. Đề dưới đây chỉ lấy câu hỏi từ đúng các văn bản trong danh mục, chia đều cho từng văn bản.' );
				?>
				<?php if ( ! empty( $syl['source_url'] ) ) : ?> <a href="<?php echo esc_url( (string) $syl['source_url'] ); ?>" target="_blank" rel="noopener nofollow">Văn bản gốc ↗</a><?php endif; ?>
			</p>

			<?php if ( $next || $parts ) : ?>
				<div class="rd-syl-facts">
					<?php if ( $next ) : ?>
						<div class="rd-syl-count<?php echo $next['days'] <= 7 ? ' is-soon' : ''; ?>"><b><?php echo esc_html( $next['days'] > 0 ? 'Còn ' . $next['days'] . ' ngày' : ( 0 === $next['days'] ? 'Thi hôm nay' : 'Đang thi' ) ); ?></b><span><?php echo esc_html( $next['label'] . ' dự kiến ' . $next['text'] ); ?></span></div>
					<?php endif; ?>
					<?php foreach ( $parts as $i => $p ) : ?>
						<div class="rd-syl-part <?php echo count( $parts ) > 1 ? 'is-part' : 'is-round'; ?>"><small><?php echo esc_html( count( $parts ) > 1 ? 'Phần ' . ( $i + 1 ) : 'Vòng 1' ); ?></small><b><?php echo esc_html( (string) ( $p['name'] ?? '' ) ); ?></b><span><?php echo esc_html( trim( ( ! empty( $p['questions'] ) ? (int) $p['questions'] . ' câu' : '' ) . ( ! empty( $p['minutes'] ) ? ' / ' . (int) $p['minutes'] . ' phút' : '' ) ) ); ?></span></div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( ! empty( $fmt['pass_rule'] ) ) : ?><p class="rd-small rd-muted">Điểm đạt: <?php echo esc_html( (string) $fmt['pass_rule'] ); ?></p><?php elseif ( ! empty( $rules['round_1'] ) ) : ?><p class="rd-small rd-muted"><?php echo esc_html( (string) $rules['round_1'] ); ?></p><?php endif; ?>

			<?php if ( $repl ) : ?>
				<?php if ( ! $has_pos ) { $render_full(); } ?>
				<div class="rd-block rd-syl-pdf">
					<h3>Bộ đề PDF bám sát danh mục <span class="rd-tag is-ok">Đã thay đề dự đoán</span></h3>
					<?php if ( $has_pos ) : // KĐ-12/2026: mỗi cấp học 1 bộ ?>
						<?php foreach ( (array) $r1['positions'] as $pos ) : ?>
							<?php $g = 'danh-muc-' . strtolower( (string) ( $pos['key'] ?? '' ) ); ?>
							<?php if ( empty( $dm_sets[ $g ] ) ) { continue; } ?>
							<p class="rd-pe-pdf"><b class="rd-syl-pdf-t"><?php echo esc_html( trim( (string) preg_replace( '/\s*\(mã số[^)]*\)/iu', '', (string) ( $pos['title'] ?? '' ) ) ) ); ?></b> <?php echo function_exists( 'cvc_pdf_button' ) ? cvc_pdf_button( 'recruitment', $rid, array( 'group' => $g, 'label' => 'Tải trọn bộ đề PDF (có đáp án)', 'variant' => 'dap-an' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?> <a class="rd-pe-set" href="<?php echo esc_url( cvc_pdf_set_url( (string) $dm_sets[ $g ] ) ); ?>">Trang bộ đề ›</a></p>
						<?php endforeach; ?>
						<p class="rd-small rd-muted">Mỗi bộ gồm đề 2 phần của cấp học (Phần I gồm văn bản dùng chung + tài liệu bổ sung, Phần II đúng ngoại ngữ – trình độ của cấp học); phiếu tô và đáp án tách theo phần.</p>
					<?php else : ?>
						<p class="rd-pe-pdf"><?php echo function_exists( 'cvc_pdf_button' ) ? cvc_pdf_button( 'recruitment', $rid, array( 'group' => 'danh-muc', 'label' => 'Tải trọn bộ ' . $main_n . ' đề PDF (có đáp án)', 'variant' => 'dap-an' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?> <small class="rd-muted"><?php echo esc_html( $full ? 'Mỗi đề gồm Phần I và Phần II, phiếu tô và đáp án tách theo phần' : 'Kèm phiếu tô, đáp án và căn cứ Điều – khoản' ); ?></small><?php if ( ! empty( $dm_sets['danh-muc'] ) ) : ?> <a class="rd-pe-set" href="<?php echo esc_url( cvc_pdf_set_url( (string) $dm_sets['danh-muc'] ) ); ?>">Trang bộ đề &amp; ảnh chia sẻ ›</a><?php endif; ?></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="rd-block">
				<h3><?php echo esc_html( $lang ? 'Phần I – Kiến thức chung' : 'Vòng 1 – Kiến thức chung' ); ?> <span class="rd-tag is-ok">Bám sát danh mục</span></h3>
				<?php if ( $exams1 ) : ?>
					<p class="rd-pe-sub"><small><?php echo esc_html( cvc_rd_exam_count_line( (array) $exams1 ) ); ?></small></p>
					<?php echo cvc_rd_exam_tiles( (array) $exams1, '', static fn ( $e ) => (string) preg_replace( '/\s·\s[^·]*$/u', '', (string) ( $e['title'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- 27/12/2026: ô đề chung ?>
				<?php else : ?>
					<p class="rd-callout is-plain"><span aria-hidden="true">⏳</span>Đang soạn câu hỏi cho các văn bản còn thiếu – đề bám sát danh mục sẽ xuất hiện tại đây, thường trong vài giờ.</p>
				<?php endif; ?>
				<?php if ( $docs ) : ?>
					<details class="rd-doctext rd-syl-docs" open>
						<summary><?php echo esc_html( count( $docs ) . ' văn bản trong danh mục' ); ?></summary>
						<ol>
							<?php foreach ( $docs as $d ) : ?>
								<li>
									<?php if ( ! empty( $d['slug'] ) ) : ?><a href="<?php echo esc_url( cvc_legal_document_url( (string) $d['slug'] ) ); ?>"><?php echo esc_html( (string) ( $d['title'] ?? '' ) ); ?></a><?php else : ?><span><?php echo esc_html( (string) ( $d['title'] ?? '' ) ); ?></span><?php endif; ?>
									<small><?php echo esc_html( (string) ( $d['number'] ?? '' ) ); ?><?php echo (int) ( $d['questions'] ?? 0 ) > 0 ? esc_html( ' · ' . (int) $d['questions'] . ' câu luyện' ) : ' · đang soạn câu'; ?></small>
									<?php foreach ( (array) ( $d['excluded_articles'] ?? array() ) as $n ) : ?><span class="rd-tag is-warn">Điều <?php echo esc_html( (string) $n ); ?> hết hiệu lực – không ôn</span><?php endforeach; ?>
									<?php if ( ! empty( $d['practice_slug'] ) ) : ?> <a class="rd-tag is-link" href="<?php echo esc_url( cvc_exam_url( (string) $d['practice_slug'] ) ); ?>">Luyện văn bản này</a><?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ol>
					</details>
				<?php endif; ?>
			</div>

			<?php $positions = array_values( array_filter( (array) ( $r1['positions'] ?? array() ), 'is_array' ) ); ?>
			<?php if ( $positions ) : // KĐ-12/2026: tài liệu bổ sung theo vị trí / cấp học là một phần bài thi Vòng 1 ?>
				<div class="rd-block rd-syl-pos">
					<h3>Tài liệu bổ sung theo cấp học <span class="rd-tag">Cùng bài thi Vòng 1</span></h3>
					<p class="rd-small rd-muted">Đề Phần I của mỗi cấp học gồm các văn bản dùng chung ở trên và tài liệu bổ sung của cấp học đó. Chọn đúng vị trí bạn dự tuyển:</p>
					<?php foreach ( $positions as $i => $pos ) : ?>
						<details class="rd-doctext rd-syl-posi"<?php echo 0 === $i ? ' open' : ''; ?>>
							<summary><?php echo esc_html( (string) ( $pos['title'] ?? '' ) ); ?></summary>
							<?php if ( ! empty( $pos['banks'] ) ) : ?><p class="rd-small rd-muted"><?php echo esc_html( 'Phần II ngoại ngữ của vị trí này: ' . implode( ' hoặc ', array_column( (array) $pos['banks'], 'label' ) ) . '.' ); ?></p><?php endif; ?>
							<?php if ( ! empty( $pos['exams'] ) ) : ?>
								<?php $bl = array_column( (array) ( $pos['banks'] ?? array() ), 'label', 'bank' ); ?>
								<?php // 29/12/2026: ô số đề như khối luật (anh Nhật "phải đồng nhất") – mỗi loại đề một hàng có dòng đầu "N đề · câu · phút". ?>
								<p class="rd-pe-sub"><b>Phần I</b> <small><?php echo esc_html( cvc_rd_exam_count_line( (array) $pos['exams'] ) ); ?></small></p>
								<?php echo cvc_rd_exam_tiles( (array) $pos['exams'], '', static fn ( $e ) => (string) preg_replace( '/\s·\s[^·]*$/u', '', (string) ( $e['title'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<?php foreach ( array_values( array_unique( array_map( static fn ( $e ) => (string) ( $e['bank'] ?? '' ), array_filter( (array) ( $pos['full_exams'] ?? array() ), 'is_array' ) ) ) ) as $fb ) : ?>
									<?php $fx = array_values( array_filter( (array) $pos['full_exams'], static fn ( $e ) => is_array( $e ) && (string) ( $e['bank'] ?? '' ) === $fb ) ); ?>
									<p class="rd-pe-sub is-full"><b><?php echo esc_html( 'Thi thử 2 phần · ' . (string) ( $bl[ $fb ] ?? 'Ngoại ngữ' ) ); ?></b> <small><?php echo esc_html( cvc_rd_exam_count_line( $fx, 'như thi thật' ) ); ?></small><?php echo function_exists( 'cvc_lang_book_btns' ) ? cvc_lang_book_btns( (string) ( $bl[ $fb ] ?? '' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- 30/12/2026: sách tiếng Anh đúng bậc ?></p>
									<?php echo cvc_rd_exam_tiles( $fx, 'rd-pe-full', static fn ( $e ) => (string) preg_replace( '/\s·\s[^·]*$/u', '', (string) ( $e['title'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<?php endforeach; ?>
							<?php endif; ?>
							<ol>
								<?php foreach ( (array) ( $pos['documents'] ?? array() ) as $d ) : ?>
									<li><?php if ( ! empty( $d['slug'] ) ) : ?><a href="<?php echo esc_url( cvc_legal_document_url( (string) $d['slug'] ) ); ?>"><?php echo esc_html( (string) ( $d['title'] ?? '' ) ); ?></a><?php else : ?><span><?php echo esc_html( (string) ( $d['title'] ?? '' ) ); ?></span><?php endif; ?>
										<small><?php echo esc_html( (string) ( $d['number'] ?? '' ) ); ?><?php echo (int) ( $d['questions'] ?? 0 ) > 0 ? esc_html( ' · ' . (int) $d['questions'] . ' câu luyện' ) : ' · đang soạn câu'; ?></small></li>
								<?php endforeach; ?>
							</ol>
						</details>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php
			$banks  = array_values( array_filter( (array) ( $lang['banks'] ?? array() ), 'is_array' ) );
			$multi  = count( $banks ) > 1 || ( 1 === count( $banks ) && 'EN2' !== ( $banks[0]['bank'] ?? '' ) );
			$alts   = array_values( array_filter( (array) ( $lang['alternatives'] ?? array() ), 'is_array' ) );
			?>
			<?php if ( $lang ) : ?>
				<div class="rd-block">
					<?php if ( $multi ) : // KĐ-12/2026: nhiều ngoại ngữ / trình độ theo cấp học ?>
						<h3>Phần II – Ngoại ngữ <span class="rd-tag">Chọn 1 theo vị trí</span></h3>
						<p class="rd-small rd-muted"><?php echo esc_html( 'Theo danh mục: ' . trim( (string) ( $lang['name'] ?? '' ) . ' ' . (string) ( $lang['level'] ?? '' ) ) . ( $alts ? '; ' . implode( '; ', array_map( static fn ( $a ) => trim( (string) $a['name'] . ' ' . (string) $a['level'] ), $alts ) ) : '' ) . '.' ); ?></p>
						<?php foreach ( $banks as $bk ) : ?>
							<div class="rd-syl-bank">
								<h4><?php echo esc_html( (string) ( $bk['label'] ?? '' ) ); ?><?php if ( ! empty( $bk['scope'] ) ) : ?> <small class="rd-muted"><?php echo esc_html( '– cấp ' . implode( ', ', (array) $bk['scope'] ) ); ?></small><?php endif; ?><?php echo function_exists( 'cvc_lang_book_btns' ) ? cvc_lang_book_btns( (string) ( $bk['label'] ?? '' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- 30/12/2026: sách tiếng Anh đúng bậc ?></h4>
								<?php if ( ! empty( $bk['exams'] ) ) : ?>
									<p class="rd-pe-sub"><small><?php echo esc_html( cvc_rd_exam_count_line( (array) $bk['exams'] ) ); ?></small></p>
									<?php echo cvc_rd_exam_tiles( (array) $bk['exams'], '', static fn ( $e ) => (string) preg_replace( '/^Đề thi thử Phần II – |\s·\s[^·]*$/u', '', (string) ( $e['title'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<?php else : ?>
									<p class="rd-callout is-plain"><span aria-hidden="true">⏳</span><?php echo esc_html( 'Đang soạn kho câu ' . (string) ( $bk['label'] ?? '' ) . ' theo các chủ đề trong danh mục – đề sẽ xuất hiện khi đủ câu đã kiểm tra chéo.' ); ?></p>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					<?php else : ?>
					<h3>Phần II – <?php echo esc_html( (string) ( $lang['name'] ?? 'Ngoại ngữ' ) ); ?> <?php if ( preg_match( '/A2|Bậc 2/u', (string) ( $lang['level'] ?? '' ) ) ) : ?><span class="rd-tag is-ok">Bậc 2 (A2)</span><?php endif; ?><?php echo function_exists( 'cvc_lang_book_btns' ) ? cvc_lang_book_btns( (string) ( $lang['name'] ?? '' ) . ' ' . (string) ( $lang['level'] ?? '' ) . ' | ' . implode( ' | ', array_map( static fn ( $e ) => (string) ( $e['title'] ?? '' ), array_filter( (array) $exams2, 'is_array' ) ) ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- 30/12/2026 ?></h3>
						<?php if ( $exams2 ) : ?>
							<p class="rd-pe-sub"><small><?php echo esc_html( cvc_rd_exam_count_line( (array) $exams2 ) ); ?></small></p>
							<?php echo cvc_rd_exam_tiles( (array) $exams2, '', static fn ( $e ) => (string) preg_replace( '/\s·\s[^·]*$/u', '', (string) ( $e['title'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- 27/12/2026: ô đề chung ?>
						<?php else : ?>
							<p class="rd-callout is-plain"><span aria-hidden="true">⏳</span>Đang soạn kho câu tiếng Anh A2 theo đúng các chủ đề dưới đây – đề Phần II sẽ xuất hiện khi đủ câu đã kiểm tra.</p>
						<?php endif; ?>
					<?php endif; ?>
					<?php if ( ! empty( $lang['topics'] ) ) : ?>
						<p class="rd-tags rd-syl-topics"><?php foreach ( (array) $lang['topics'] as $t ) : ?><span class="rd-tag"><?php echo esc_html( cvc_syl_topic_short( (string) $t ) ); ?></span><?php endforeach; ?></p>
					<?php endif; ?>
					<?php if ( $exempt ) : ?>
						<details class="rd-doctext rd-syl-exempt" data-syl-exempt>
							<summary>Mình có được miễn phần ngoại ngữ không?</summary>
							<p class="rd-small rd-muted">Đánh dấu nếu bạn thuộc trường hợp nào dưới đây (theo thông báo tuyển dụng):</p>
							<?php foreach ( $exempt as $i => $x ) : ?>
								<label class="rd-check"><input type="checkbox" value="1"> <span><?php echo esc_html( (string) $x ); ?></span></label>
							<?php endforeach; ?>
							<p class="rd-syl-exempt-out" aria-live="polite">Chưa thuộc trường hợp miễn: bạn cần đạt từ 50% số câu ở Phần II.</p>
						</details>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! $repl && ! $has_pos ) { $render_full(); } ?>

			<?php
			// PHỦ-ĐỀ (vòng 7): Bộ đề luyện phủ kiến thức – mỗi vị trí 1 bộ, phủ mọi Điều có câu hỏi của danh mục.
			$cov = array_values( array_filter( (array) ( $plan['coverage_sets'] ?? array() ), 'is_array' ) );
			if ( $cov ) :
				?>
				<div class="rd-block rd-syl-cover" id="luyen-phu" data-cov-rid="<?php echo (int) $rid; ?>">
					<h3>Bộ đề luyện phủ kiến thức</h3>
					<p class="rd-kindline"><span class="rd-kind">Bám danh mục ôn tập chính thức</span> Giúp ôn tập toàn bộ các Điều thuộc phạm vi. Không phải đề thi thật – để làm quen cấu trúc thi, dùng <b>Đề thi thử</b> ở trên.</p>
					<?php foreach ( $cov as $set ) : $n = count( (array) $set['exams'] ); ?>
						<div class="rd-cov-set" data-cov-prefix="<?php echo esc_attr( (string) ( $set['prefix'] ?? '' ) ); ?>">
							<p class="rd-small"><b><?php echo esc_html( ! empty( $set['title'] ) ? trim( (string) preg_replace( '/\s*\(mã số[^)]*\)/iu', '', (string) $set['title'] ) ) : 'Toàn bộ danh mục' ); ?></b> · <?php echo (int) $n; ?> đề × 60 câu · phủ <?php echo (int) ( $set['articles'] ?? 0 ); ?> Điều có câu hỏi của <?php echo (int) ( $set['documents'] ?? 0 ); ?> văn bản <span class="rd-cov-prog" data-cov-prog hidden></span></p>
							<?php echo cvc_rd_exam_chips( array_map( static fn ( $ex, $i ) => array( 'u' => cvc_exam_url( (string) ( $ex['slug'] ?? '' ) ), 't' => 'Đề ' . ( $i + 1 ) . '/' . $n . ' · ' . (int) ( $ex['total_questions'] ?? 0 ) . ' câu · ' . (int) ( $ex['duration_minutes'] ?? 0 ) . ' phút', 'n' => $i + 1, 'attr' => 'data-cov-exam="' . (int) ( $ex['id'] ?? 0 ) . '"' ), array_values( (array) $set['exams'] ), array_keys( array_values( (array) $set['exams'] ) ) ), 'rd-cov-grid' ); // phpcs:ignore WordPress.Security.EscapeOutput -- 27/12/2026: ô số xanh như ôn phủ luật ?>
						</div>
					<?php endforeach; ?>
				</div>
				<?php if ( function_exists( 'cvc_auth_token' ) && null !== cvc_auth_token() ) : ?>
				<script>
				(function(){var w=document.querySelector('[data-cov-rid]');if(!w||!window.fetch)return;var fd=new FormData();fd.append('action','cvc_coverage_progress');fd.append('rid',w.getAttribute('data-cov-rid'));
				fetch(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){var sets=(j&&j.success&&j.data&&j.data.sets)||[];sets.forEach(function(s){var box=w.querySelector('[data-cov-prefix="'+s.prefix+'"]');if(!box)return;(s.exams||[]).forEach(function(e){var a=box.querySelector('[data-cov-exam="'+e.exam_id+'"]');if(a&&e.done){a.classList.add('is-done');a.setAttribute('title','Đã làm'+(e.best!==null?' – cao nhất '+e.best+'%':''));}});var p=box.querySelector('[data-cov-prog]');if(p){p.hidden=false;p.textContent='· Bạn đã làm '+s.done+'/'+(s.exams||[]).length+' đề, đã gặp '+s.articles_seen+'/'+s.articles_total+' Điều';}});}).catch(function(){});})();
				</script>
				<?php endif; ?>
			<?php endif; ?>

			<?php if ( $match ) : ?>
				<div class="rd-block rd-syl-match">
					<h3>Bộ đề dự đoán trước đây khớp <?php echo (int) $match['pct']; ?>% danh mục</h3>
					<p class="rd-small rd-muted">Trước khi Hội đồng công bố danh mục, Công Viên Chức dựng đề dự đoán từ căn cứ của thông báo.<?php echo $repl ? ' Bộ đề đó đã được thay bằng đề bám sát danh mục ở trên (liên kết cũ tự chuyển sang đề mới, kết quả đã làm vẫn được lưu).' : ''; ?> Đây là phần chênh lệch để bạn ôn bổ sung:</p>
					<?php if ( ! empty( $match['missing'] ) ) : ?><p class="rd-small"><b>Cần ôn thêm:</b> <?php echo esc_html( implode( ', ', array_map( 'strval', (array) $match['missing'] ) ) ); ?></p><?php endif; ?>
					<?php if ( ! empty( $match['off_list'] ) ) : ?><p class="rd-small"><b>Không có trong danh mục vòng 1 (có thể bớt):</b> <?php echo esc_html( implode( ', ', array_map( static fn ( $x ) => (string) ( $x['number'] ?? '' ), (array) $match['off_list'] ) ) ); ?></p><?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $fmt['round_2'] ) ) : ?><p class="rd-small rd-muted"><b>Vòng 2:</b> <?php echo esc_html( (string) $fmt['round_2'] ); ?></p><?php endif; ?>
		</div>
	</section>
	<?php if ( $exempt ) : ?>
	<script>
	(function(){var w=document.querySelector('[data-syl-exempt]');if(!w)return;var o=w.querySelector('.rd-syl-exempt-out');w.addEventListener('change',function(){var n=w.querySelectorAll('input:checked').length;o.textContent=n?'Bạn có thể thuộc trường hợp miễn phần ngoại ngữ – nộp kèm văn bằng chứng minh theo hướng dẫn của Hội đồng; nếu được miễn, chỉ cần ôn Phần I.':'Chưa thuộc trường hợp miễn: bạn cần đạt từ 50% số câu ở Phần II.';o.classList.toggle('is-ok',n>0);});})();
	</script>
	<?php endif; ?>
	<?php
}

/**
 * Form "Bổ sung thông tin tin tuyển dụng" (người dùng đăng nhập).
 * 11/12/2026: gửi tài liệu ôn tập -> /syllabus-submissions (quản trị duyệt, đọc chữ, trích danh mục).
 * 26/12/2026: thêm lịch thi, danh sách / kết quả, văn bản mới của đơn vị, thông tin khác -> Hộp góp ý (cvc_fb_submit).
 */
function cvc_rd_render_syllabus_submit( array $recruitment, bool $has_plan ): void {
	$rid = (int) ( $recruitment['id'] ?? 0 );
	if ( $rid <= 0 ) {
		return;
	}
	$logged = function_exists( 'cvc_auth_token' ) && null !== cvc_auth_token();
	$types  = array(
		'syllabus' => 'Danh mục / tài liệu ôn tập',
		'schedule' => 'Lịch thi, địa điểm thi',
		'list'     => 'Danh sách dự thi, kết quả',
		'document' => 'Thông báo / văn bản mới của đơn vị',
		'other'    => 'Thông tin khác',
	);
	?>
	<section class="rd-card rd-syl-send" id="gui-tai-lieu" aria-labelledby="rd-sylsend-h">
		<div class="rd-card-head"><h2 id="rd-sylsend-h"><span class="rd-ico" aria-hidden="true">⇪</span>Bổ sung thông tin tin tuyển dụng</h2></div>
		<div class="rd-card-body">
			<p class="rd-muted"><?php echo esc_html( $has_plan ? 'Có tài liệu ôn tập mới hơn, lịch thi, danh sách dự thi hay văn bản mới của đơn vị?' : 'Bạn thấy tài liệu ôn tập, lịch thi, danh sách dự thi hay văn bản mới của đơn vị?' ); ?> Gửi ảnh chụp, tệp hoặc link cho Công Viên Chức. Ban biên tập đối chiếu nguồn rồi cập nhật trang tin cho mọi người. Người gửi được duyệt có tên ở mục <a href="<?php echo esc_url( home_url( '/vinh-danh/#bao-tin' ) ); ?>">Người báo tin</a> và được tặng thêm ngày gói tháng.</p>
			<?php if ( ! $logged ) : ?>
				<a class="rd-btn" href="<?php echo esc_url( add_query_arg( 'redirect_to', rawurlencode( (string) cvc_recruitment_url( (string) ( $recruitment['slug'] ?? '' ) ) . '#gui-tai-lieu' ), home_url( '/dang-nhap/' ) ) ); ?>">Đăng nhập để gửi thông tin</a>
			<?php else : ?>
				<form class="rd-syl-form" data-syl-form enctype="multipart/form-data" novalidate>
					<input type="hidden" name="action" value="cvc_syllabus_submit">
					<input type="hidden" name="rid" value="<?php echo (int) $rid; ?>">
					<?php wp_nonce_field( 'cvc_syllabus_submit', 'n', false ); ?>
					<label for="rd-syl-type">Loại thông tin</label>
					<select id="rd-syl-type" name="info_type">
						<?php foreach ( $types as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $l ); ?></option><?php endforeach; ?>
					</select>
					<label for="rd-syl-files">Ảnh chụp / PDF / Word / Excel (tối đa <span data-syl-max>10</span> tệp, mỗi tệp ≤ 15MB)</label>
					<input id="rd-syl-files" type="file" name="files[]" multiple accept=".jpg,.jpeg,.png,.webp,.heic,.pdf,.docx,.doc,.xlsx,.xls">
					<label for="rd-syl-url">Link nguồn (nếu có)</label>
					<input id="rd-syl-url" type="url" name="source_url" placeholder="https://...">
					<label for="rd-syl-note" data-syl-notelbl>Ghi chú (không bắt buộc)</label>
					<textarea id="rd-syl-note" name="note" maxlength="1500" rows="2" placeholder="VD: ảnh chụp từ bảng tin của trường; thi ngày 10/01 tại..."></textarea>
					<button class="rd-btn" type="submit">Gửi thông tin</button>
					<p class="rd-small" data-syl-msg aria-live="polite"></p>
				</form>
				<script>
				(function(){var f=document.querySelector('[data-syl-form]');if(!f)return;var m=f.querySelector('[data-syl-msg]'),b=f.querySelector('button'),ty=f.querySelector('select'),mx=f.querySelector('[data-syl-max]'),nl=f.querySelector('[data-syl-notelbl]'),t0=Date.now();
				function sync(){var s=ty.value==='syllabus';mx.textContent=s?'10':'5';nl.textContent=s?'Ghi chú (không bắt buộc)':'Nội dung (viết ngắn nếu không có tệp)';}ty.addEventListener('change',sync);sync();
				f.addEventListener('submit',function(e){e.preventDefault();var fl=f.querySelector('input[type=file]').files,s=ty.value==='syllabus',note=f.note.value.trim(),url=f.source_url.value.trim();
				if(s&&!fl.length){m.textContent='Chọn ít nhất 1 tệp.';return;}if(fl.length>(s?10:5)){m.textContent='Tối đa '+(s?10:5)+' tệp.';return;}if(!s&&!fl.length&&!note&&!url){m.textContent='Chọn tệp, dán link hoặc viết vài dòng.';return;}
				var fd;if(s){fd=new FormData(f);}else{fd=new FormData();fd.append('action','cvc_fb_submit');fd.append('kind','recruitment_info');fd.append('reason',ty.value);fd.append('message',note+(url?'\nNguồn: '+url:''));fd.append('page_url',location.href);fd.append('t',String(Date.now()-t0));fd.append('ctx[recruitment_id]',f.rid.value);for(var i=0;i<fl.length;i++){fd.append('files[]',fl[i]);}}
				b.disabled=true;m.textContent='Đang gửi...';fetch(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){m.textContent=(j&&j.data&&j.data.message)||(j&&j.success?'Đã gửi.':'Gửi chưa được, thử lại sau.');if(j&&j.success){f.reset();sync();}}).catch(function(){m.textContent='Lỗi mạng, thử lại sau.';}).finally(function(){b.disabled=false;});});})();
				</script>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

function cvc_ajax_syllabus_submit(): void {
	if ( ! check_ajax_referer( 'cvc_syllabus_submit', 'n', false ) ) {
		wp_send_json_error( array( 'message' => 'Phiên làm việc hết hạn, tải lại trang.' ), 403 );
	}
	$token = function_exists( 'cvc_auth_token' ) ? cvc_auth_token() : null;
	if ( null === $token ) {
		wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập.' ), 401 );
	}
	$rid   = absint( $_POST['rid'] ?? 0 );
	$files = array();
	$raw   = $_FILES['files'] ?? array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$names = (array) ( $raw['name'] ?? array() );
	foreach ( $names as $i => $name ) {
		$tmp = (string) ( $raw['tmp_name'][ $i ] ?? '' );
		if ( '' === $tmp || ! is_uploaded_file( $tmp ) || (int) ( $raw['error'][ $i ] ?? 1 ) !== 0 ) {
			continue;
		}
		if ( count( $files ) >= 10 ) {
			break;
		}
		$files[ 'files[' . count( $files ) . ']' ] = array( $tmp, sanitize_file_name( (string) $name ), 'application/octet-stream' );
	}
	if ( ! $files ) {
		wp_send_json_error( array( 'message' => 'Chọn ít nhất 1 tệp.' ), 422 );
	}
	$client = new CVC_Api_Client( null, 60 );
	$res    = $client->post_multipart(
		'/api/recruitments/' . $rid . '/syllabus-submissions',
		array_filter(
			array(
				'source_url' => esc_url_raw( wp_unslash( (string) ( $_POST['source_url'] ?? '' ) ) ),
				'note'       => mb_substr( sanitize_text_field( wp_unslash( (string) ( $_POST['note'] ?? '' ) ) ), 0, 500 ),
			)
		),
		$files,
		$token
	);
	$msg = (string) ( $res['data']['message'] ?? ( $res['error'] ?? '' ) );
	if ( $res['ok'] ) {
		wp_send_json_success( array( 'message' => $msg ) );
	}
	wp_send_json_error( array( 'message' => '' !== $msg ? $msg : 'Gửi chưa được, thử lại sau.' ), (int) ( $res['status'] ?: 500 ) );
}

/**
 * 13/12/2026: Tên nhóm ngành của bộ đề GEN-{mã} (nối sau nhãn "Đề ôn tập theo nhóm ngành").
 */
function cvc_rd_gen_sector( string $prefix ): string {
	$names = array(
		'GEN-GD'   => 'Giáo dục',
		'GEN-YT'   => 'Y tế',
		'GEN-NV'   => 'Nội vụ – Hành chính',
		'GEN-TC'   => 'Tài chính – Thuế – Kho bạc',
		'GEN-TP'   => 'Tư pháp – Hộ tịch',
		'GEN-NNMT' => 'Nông nghiệp – Môi trường',
		'GEN-VH'   => 'Du lịch',
		'GEN-KHCN' => 'Khoa học – Công nghệ – Chuyển đổi số',
	);
	return isset( $names[ $prefix ] ) ? ' – ' . $names[ $prefix ] : '';
}

/**
 * Vòng 7 (12/12/2026): Đề ôn tập kiến thức chung / theo nhóm ngành gắn vào tin (link_type=general).
 * Do Công Viên Chức biên soạn – KHÔNG phải đề của Hội đồng, KHÔNG phải danh mục chính thức, không thay đề riêng theo vị trí.
 *
 * @param array<int, array<string, mixed>> $gen
 */
function cvc_rd_render_general_sets( array $gen, bool $has_official, bool $expired = false ): void {
	if ( ! $gen ) {
		return;
	}
	$groups = array();
	foreach ( $gen as $e ) {
		if ( ! preg_match( '/^(GEN-[A-Z0-9]+)-(\d+)$/', (string) ( $e['code'] ?? '' ), $m ) ) {
			continue;
		}
		$groups[ $m[1] ]['exams'][ (int) $m[2] ] = $e;
		$groups[ $m[1] ]['kind']                 = (array) ( $e['kind'] ?? array() );
		$groups[ $m[1] ]['basis']                = (string) ( $e['link_basis'] ?? '' );
	}
	uksort( $groups, static fn ( $a, $b ) => ( in_array( $a, array( 'GEN-KTC', 'GEN-KTCC', 'GEN-KTVC', 'GEN-HD' ), true ) ? 0 : 1 ) <=> ( in_array( $b, array( 'GEN-KTC', 'GEN-KTCC', 'GEN-KTVC', 'GEN-HD' ), true ) ? 0 : 1 ) ?: strcmp( $a, $b ) );
	// 13/12/2026: tin hợp đồng – liên kết "reference" (chỉ tham khảo), không phải đề ôn tập chung cho công chức, viên chức.
	$is_ref = (bool) array_filter( $gen, static fn ( $e ) => 'reference' === ( $e['link_type'] ?? '' ) );
	if ( $is_ref ) {
		cvc_rd_render_contract_sets( $groups, $expired );
		return;
	}
	?>
	<section class="rd-card rd-gen" id="de-on-tap-chung" aria-labelledby="rd-gen-h">
		<div class="rd-card-head"><h2 id="rd-gen-h"><span class="rd-ico" aria-hidden="true">✎</span><?php echo $has_official ? 'Ôn rộng thêm – đề ôn tập do Công Viên Chức biên soạn' : 'Đề ôn tập do Công Viên Chức biên soạn'; ?></h2></div>
		<div class="rd-card-body">
			<?php if ( $expired ) : ?><p class="rd-callout"><span aria-hidden="true">✎</span><span><b>Đã hết hạn nộp hồ sơ</b> – nếu bạn đã nộp, hãy tiếp tục ôn tập cho kỳ thi sắp tới với các bộ đề dưới đây.</span></p><?php endif; ?>
			<?php
			// 19/12/2026: đo thí điểm – 27 lượt xem trang đề GEN nhưng chỉ 1 lượt làm / 7 ngày. Trước đây là lưới 27 ô "Đề n/27" dưới 2 đoạn lưu ý dài;
			// nay mỗi bộ có 1 nút chính làm ngay (đề đầu tiên), lợi ích rõ, lưới đề thu gọn, lưu ý giữ nguyên ý nhưng ngắn.
			$cvc_gi = 0;
			foreach ( $groups as $prefix => $g ) :
				ksort( $g['exams'] );
				$n     = count( $g['exams'] );
				$k     = (array) $g['kind'];
				$first = reset( $g['exams'] );
				$fi    = (int) key( $g['exams'] );
				$mins  = (int) ( $first['duration_minutes'] ?? 60 );
				$qs    = (int) ( $first['total_questions'] ?? 60 );
				?>
				<div class="rd-block rd-gen-set">
					<h3><?php echo esc_html( (string) ( $k['label'] ?? 'Đề ôn tập' ) . ( 'nganh' === ( $k['kind'] ?? '' ) ? cvc_rd_gen_sector( $prefix ) : '' ) ); ?> <small class="rd-gen-n"><?php echo (int) $n; ?> đề</small></h3>
					<p class="rd-gen-gain"><?php echo esc_html( $qs . ' câu · ' . $mins . ' phút, tính giờ như phòng thi. Nộp bài là có điểm, đáp án và căn cứ pháp luật cho từng câu – biết ngay phần nào cần ôn thêm. Miễn phí.' ); ?></p>
					<p class="rd-gen-act"><a class="rd-btn is-gold" href="<?php echo esc_url( cvc_exam_url( (string) ( $first['slug'] ?? '' ) ) ); ?>" data-cvc-go="rd-gen-start-<?php echo esc_attr( strtolower( $prefix ) ); ?>">Làm Đề <?php echo (int) $fi; ?> ngay →</a></p>
					<details class="rd-gen-more"<?php echo 0 === $cvc_gi && $n <= 4 ? ' open' : ''; ?>><summary>Chọn đề khác trong <?php echo (int) $n; ?> đề</summary>
						<?php echo cvc_rd_exam_chips( array_map( static fn ( $ex, $i ) => array( 'u' => cvc_exam_url( (string) ( $ex['slug'] ?? '' ) ), 't' => 'Đề ' . $i . '/' . $n . ' · ' . (int) ( $ex['total_questions'] ?? 0 ) . ' câu · ' . (int) ( $ex['duration_minutes'] ?? 0 ) . ' phút', 'n' => (int) $i ), array_values( $g['exams'] ), array_keys( $g['exams'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</details>
				</div>
				<?php
				$cvc_gi++;
			endforeach;
			?>
			<p class="rd-kindline"><span class="rd-kind is-ref">Tham khảo – do Công Viên Chức biên soạn</span> <?php echo $has_official ? 'Đã có danh mục ôn tập chính thức – ưu tiên đề bám sát danh mục ở trên; các bộ này để ôn rộng thêm.' : 'Hội đồng chưa công bố danh mục tài liệu ôn tập – khi có, hệ thống thêm đề riêng theo danh mục của tin.'; ?> Không phải đề của Hội đồng tuyển dụng, không thay cho đề riêng của từng vị trí.</p>
			<style>.rd-gen-set h3 .rd-gen-n{font-weight:600;color:#6b7785;font-size:.8em}.rd-gen-gain{margin:4px 0 8px;line-height:1.55}.rd-gen-act{margin:0 0 8px}.rd-gen-more summary{cursor:pointer;font-weight:700;color:#1767aa;font-size:14px;margin:4px 0}.rd-gen-more .rd-pe-chips{margin-top:8px}</style>
		</div>
	</section>
	<?php
}

/**
 * 13/12/2026: Tin tuyển theo hình thức hợp đồng – khối "Kiến thức nên ôn" (chỉ tham khảo) + thẻ chuẩn bị hồ sơ, phỏng vấn.
 * Phạm vi 2 nghị định lấy từ Điều 1 của chính văn bản (trang văn bản pháp luật trên site).
 */
function cvc_rd_render_contract_sets( array $groups, bool $expired = false ): void {
	$doc = static fn ( string $slug, string $label ) => '<a href="' . esc_url( cvc_legal_document_url( $slug ) ) . '">' . esc_html( $label ) . '</a>';
	?>
	<section class="rd-card rd-gen" id="de-on-tap-chung" aria-labelledby="rd-gen-h">
		<div class="rd-card-head"><h2 id="rd-gen-h"><span class="rd-ico" aria-hidden="true">✎</span>Kiến thức nên ôn cho vị trí hợp đồng</h2></div>
		<div class="rd-card-body">
			<?php if ( $expired ) : ?><p class="rd-callout"><span aria-hidden="true">✎</span><span><b>Đã hết hạn nộp hồ sơ</b> – nếu bạn đã nộp, hãy chuẩn bị cho vòng xét chọn / phỏng vấn với các nội dung dưới đây.</span></p><?php endif; ?>
			<p class="rd-callout is-plain"><span aria-hidden="true">ⓘ</span><span>Tin này tuyển theo <b>hình thức hợp đồng</b>. Cách xét chọn do đơn vị nêu trong thông báo (thường là xét hồ sơ, phỏng vấn hoặc kiểm tra chuyên môn) – <b>không có môn thi kiến thức chung</b> như thi tuyển công chức, viên chức. Các bộ đề dưới đây chỉ để tham khảo, do Công Viên Chức biên soạn, không phải đề của đơn vị tuyển dụng.</span></p>
			<?php foreach ( $groups as $prefix => $g ) : ksort( $g['exams'] ); $n = count( $g['exams'] ); $k = (array) $g['kind']; ?>
				<div class="rd-block">
					<h3><?php echo esc_html( (string) ( $k['label'] ?? 'Đề ôn tập' ) . cvc_rd_gen_sector( $prefix ) ); ?></h3>
					<p class="rd-kindline"><span class="rd-kind is-ref">Tham khảo – do Công Viên Chức biên soạn</span> <?php echo esc_html( (string) ( $k['description'] ?? '' ) ); ?> · <?php echo (int) $n; ?> đề × 60 câu</p>
					<?php echo cvc_rd_exam_chips( array_map( static fn ( $ex, $i ) => array( 'u' => cvc_exam_url( (string) ( $ex['slug'] ?? '' ) ), 't' => 'Đề ' . $i . '/' . $n . ' · ' . (int) ( $ex['total_questions'] ?? 0 ) . ' câu · ' . (int) ( $ex['duration_minutes'] ?? 0 ) . ' phút', 'n' => (int) $i ), array_values( $g['exams'] ), array_keys( $g['exams'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</div>
			<?php endforeach; ?>
			<div class="rd-block rd-contract-prep">
				<h3>Chuẩn bị hồ sơ và phỏng vấn</h3>
				<ul class="rd-steps-line">
					<li><b>Đọc kỹ thông báo gốc</b>Vị trí, số lượng, điều kiện, danh mục hồ sơ, hạn nộp và cách xét chọn đều do đơn vị quy định trong thông báo – xem văn bản gốc ở trang này.</li>
					<li><b>Hồ sơ đúng danh mục</b>Chuẩn bị đủ giấy tờ theo đúng danh mục trong thông báo; mang bản chính để đối chiếu khi đơn vị yêu cầu.</li>
					<li><b>Biết mình ký loại hợp đồng nào</b><?php echo $doc( '1112022nd-cp-2022', 'Nghị định 111/2022/NĐ-CP' ); ?> quy định hợp đồng đối với một số loại công việc trong cơ quan hành chính và đơn vị sự nghiệp công lập; <?php echo $doc( '1732025nd-cp-2025', 'Nghị định 173/2025/NĐ-CP' ); ?> quy định hợp đồng thực hiện nhiệm vụ của công chức; quyền, nghĩa vụ khi giao kết hợp đồng lao động theo <?php echo $doc( '452019qh14-2019', 'Bộ luật Lao động 2019' ); ?>.</li>
					<li><b>Ôn chuyên môn của vị trí</b>Phỏng vấn thường hỏi kiến thức, kỹ năng của công việc sẽ làm và hiểu biết về đơn vị – nên tìm hiểu chức năng, nhiệm vụ của đơn vị trước.</li>
					<li><b>Chưa rõ thì hỏi đơn vị</b>Liên hệ đầu mối trong thông báo nếu chưa rõ hồ sơ, thời gian hay hình thức xét chọn.</li>
				</ul>
			</div>
		</div>
	</section>
	<?php
}

/** Vòng 7: tiến độ cá nhân trên bộ đề luyện phủ (người đăng nhập). */
function cvc_ajax_coverage_progress(): void {
	$token = function_exists( 'cvc_auth_token' ) ? cvc_auth_token() : null;
	$rid   = absint( $_POST['rid'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( null === $token || $rid <= 0 ) {
		wp_send_json_success( array( 'sets' => array() ) );
	}
	$res = ( new CVC_Api_Client( null, 10 ) )->get( '/api/me/coverage-progress', array( 'recruitment_id' => $rid ), $token );
	wp_send_json_success( array( 'sets' => $res['ok'] ? (array) ( $res['data']['sets'] ?? array() ) : array() ) );
}
add_action( 'wp_ajax_cvc_coverage_progress', 'cvc_ajax_coverage_progress' );
add_action( 'wp_ajax_nopriv_cvc_coverage_progress', 'cvc_ajax_coverage_progress' );

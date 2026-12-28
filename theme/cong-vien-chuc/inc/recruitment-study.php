<?php
/**
 * GD4 - On thi theo dot tuyen dung (danh muc tai lieu on tap cua Hoi dong) + can cu phap ly.
 * Du lieu tu API /recruitments/{slug}: study_plan, legal_basis.
 *
 * @package CongVienChuc
 */

defined( 'ABSPATH' ) || exit;

/**
 * Nhan vong thi cua de gan voi dot (exam_recruitment.exam_stage).
 */
function cvc_exam_stage_label( string $stage ): string {
	$map = array(
		'stage_1'     => 'Vòng 1',
		'knowledge'   => 'Vòng 1',
		'stage_2'     => 'Vòng 2',
		'specialized' => 'Vòng 2',
	);
	return $map[ $stage ] ?? ( '' !== $stage ? $stage : '' );
}

/**
 * Chip trang thai on tap cua 1 van ban trong danh muc.
 */
function cvc_study_doc_status( array $doc ): array {
	$q = (int) ( $doc['questions'] ?? 0 );
	switch ( (string) ( $doc['status'] ?? '' ) ) {
		case 'ready':
			return array( 'Đủ câu luyện (' . $q . ')', 'text-emerald-300 border-emerald-400/40' );
		case 'partial':
			return array( 'Có ' . $q . ' câu', 'text-cyan-300 border-cyan-400/40' );
		case 'preparing':
			return array( 'Đang soạn câu hỏi', 'text-amber-300 border-amber-400/40' );
		default:
			return array( 'Chưa có toàn văn', 'text-slate-400 border-slate-600' );
	}
}

/**
 * Danh sach van ban cua 1 vong / 1 vi tri.
 */
function cvc_render_study_docs( array $docs ): void {
	if ( empty( $docs ) ) {
		return;
	}
	echo '<ul class="divide-y divide-slate-200 border border-slate-300 rounded-2xl overflow-hidden">';
	foreach ( $docs as $doc ) {
		list( $label, $tone ) = cvc_study_doc_status( $doc );
		$number = (string) ( $doc['number'] ?? '' );
		$title  = (string) ( $doc['title'] ?? '' );
		echo '<li class="px-4 py-3 bg-white flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4">';
		echo '<div class="flex-1 min-w-0">';
		if ( ! empty( $doc['slug'] ) ) {
			echo '<a class="text-sm font-semibold text-ink hover:text-emerald-800 leading-snug" href="' . esc_url( cvc_legal_document_url( (string) $doc['slug'] ) ) . '">' . esc_html( $title ) . '</a>';
		} else {
			echo '<span class="text-sm font-semibold text-ink leading-snug">' . esc_html( $title ) . '</span>';
		}
		echo '<span class="block text-[11px] text-acc mt-0.5">' . esc_html( $number ) . ( ! empty( $doc['expired'] ) ? ' <span class="text-red-700 font-sans">· hết hiệu lực</span>' : '' ) . '</span>';
		echo '</div>';
		echo '<div class="flex flex-wrap items-center gap-2 shrink-0">';
		echo '<span class="text-[10px] font-bold px-2 py-0.5 rounded-full border ' . esc_attr( $tone ) . '">' . esc_html( $label ) . '</span>';
		if ( ! empty( $doc['practice_slug'] ) ) {
			echo '<a class="text-[11px] font-bold px-2.5 py-1 rounded-lg bg-acc-soft border border-acc-line text-acc hover:bg-acc-soft" href="' . esc_url( cvc_exam_url( (string) $doc['practice_slug'] ) ) . '">Luyện tập</a>';
		}
		echo '</div></li>';
	}
	echo '</ul>';
}

/**
 * The de thi thu.
 */
function cvc_render_study_exam_link( array $exam, string $accent = 'emerald' ): void {
	$tones = array(
		'emerald' => 'border-acc-line hover:border-acc-2 text-emerald-800',
		'amber'   => 'border-acc-line hover:border-acc-2 text-acc',
	);
	echo '<a href="' . esc_url( cvc_exam_url( (string) ( $exam['slug'] ?? '' ) ) ) . '" class="block p-3.5 rounded-2xl bg-white border ' . esc_attr( $tones[ $accent ] ?? $tones['emerald'] ) . '">';
	// Ten day du co hau to " · <ten dot>" - trong muc lo trinh cua chinh dot do thi bo di cho gon.
	$label = preg_replace( '/\s·\s[^·]*$/u', '', (string) ( $exam['title'] ?? '' ) );
	echo '<span class="block text-sm font-bold leading-snug">' . esc_html( (string) $label ) . '</span>';
	echo '<span class="block text-[11px] text-ink-muted mt-1">' . esc_html( (int) ( $exam['total_questions'] ?? 0 ) . ' câu · ' . (int) ( $exam['duration_minutes'] ?? 0 ) . ' phút' ) . '</span>';
	echo '</a>';
}

/**
 * Muc "On thi theo danh muc cua Hoi dong" tren trang tin tuyen dung.
 */
function cvc_render_recruitment_study_plan( array $plan ): void {
	$syllabus = (array) ( $plan['syllabus'] ?? array() );
	$progress = (array) ( $plan['progress'] ?? array() );
	$round1   = (array) ( $plan['round_1'] ?? array() );
	$round2   = (array) ( $plan['round_2'] ?? array() );
	$rules    = (array) ( $plan['rules'] ?? array() );
	$total    = max( 1, (int) ( $progress['documents'] ?? 0 ) );
	$withq    = (int) ( $progress['with_questions'] ?? 0 );
	$pct      = (int) round( 100 * $withq / $total );
	?>
	<section id="lo-trinh-on" class="dz-panel space-y-6">
		<div class="border-b border-slate-300 pb-4 space-y-2">
			<p class="text-[11px] font-black uppercase tracking-wider text-acc">Ôn đúng danh mục của Hội đồng tuyển dụng</p>
			<h2 class="text-lg sm:text-xl font-extrabold text-ink leading-snug">Lộ trình ôn thi cho đợt này</h2>
			<p class="text-xs text-ink-muted">
				Theo Danh mục tài liệu ôn tập <?php echo esc_html( (string) ( $syllabus['notice_number'] ?? '' ) ); ?>
				<?php if ( ! empty( $syllabus['issued_date'] ) ) : ?>
					ngày <?php echo esc_html( cvc_format_date_vn( (string) $syllabus['issued_date'] ) ); ?>
				<?php endif; ?>
				<?php if ( ! empty( $syllabus['source_url'] ) ) : ?>
					· <a class="text-acc hover:underline" href="<?php echo esc_url( (string) $syllabus['source_url'] ); ?>" target="_blank" rel="noopener nofollow">văn bản gốc</a>
				<?php endif; ?>
			</p>
			<div class="flex items-center gap-3 pt-1">
				<div class="flex-1 h-2 rounded-full bg-white overflow-hidden" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( (string) $pct ); ?>">
					<div class="h-full bg-acc text-white" style="width: <?php echo esc_attr( (string) $pct ); ?>%"></div>
				</div>
				<span class="text-[11px] text-ink-2 tabular-nums whitespace-nowrap"><?php echo esc_html( $withq . '/' . (int) ( $progress['documents'] ?? 0 ) ); ?> văn bản đã có câu luyện</span>
			</div>
		</div>

		<?php if ( ! empty( $round1['documents'] ) ) : ?>
			<div class="space-y-3">
				<div class="flex flex-wrap items-baseline justify-between gap-2">
					<h3 class="text-base font-extrabold text-ink">Vòng 1 · Kiến thức, năng lực chung <span class="text-xs font-semibold text-ink-muted">(mọi thí sinh)</span></h3>
					<span class="text-[11px] text-ink-muted"><?php echo esc_html( count( $round1['documents'] ) ); ?> văn bản</span>
				</div>
				<?php if ( ! empty( $rules['round_1'] ) ) : ?>
					<p class="text-xs text-ink-muted"><?php echo esc_html( (string) $rules['round_1'] ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $round1['exams'] ) ) : ?>
					<div class="grid sm:grid-cols-3 gap-3">
						<?php foreach ( $round1['exams'] as $exam ) { cvc_render_study_exam_link( (array) $exam, 'emerald' ); } ?>
					</div>
				<?php endif; ?>
				<?php cvc_render_study_docs( (array) $round1['documents'] ); ?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $round2 ) ) : ?>
			<div class="space-y-3" data-cvc-study-round2>
				<div class="flex flex-wrap items-baseline justify-between gap-2">
					<?php $r2_practice = ! empty( $plan['round_2_info']['practice'] ) || 'thuc_hanh' === ( $plan['round_2_info']['kind'] ?? '' ); ?>
					<h3 class="text-base font-extrabold text-ink">Vòng 2 · <?php echo $r2_practice ? 'Thực hành giảng dạy' : 'Nghiệp vụ chuyên ngành'; ?> <span class="text-xs font-semibold text-ink-muted">(theo vị trí dự tuyển)</span></h3>
					<span class="text-[11px] text-ink-muted"><?php echo esc_html( count( $round2 ) ); ?> vị trí</span>
				</div>
				<?php if ( ! empty( $rules['round_2'] ) && empty( $plan['round_2_info']['content'] ) && ! $r2_practice ) : ?>
					<p class="text-xs text-ink-muted"><?php echo esc_html( (string) $rules['round_2'] ); ?></p>
				<?php endif; ?>
				<label for="cvc-study-position" class="block text-xs font-bold text-ink-2">Chọn vị trí bạn dự tuyển</label>
				<select id="cvc-study-position" class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-acc-line border-slate-400 bg-white">
					<?php foreach ( $round2 as $i => $sec ) : ?>
						<option value="<?php echo esc_attr( (string) ( $sec['id'] ?? $i ) ); ?>"><?php echo esc_html( trim( ( ! empty( $sec['code'] ) && empty( $sec['lesson_count'] ) && empty( $sec['scope_items'] ) ? $sec['code'] . '. ' : '' ) . wp_trim_words( (string) ( $sec['title'] ?? '' ), 26 ) ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php cvc_render_round2_info( (array) ( $plan['round_2_info'] ?? array() ) ); ?>
				<?php cvc_render_round2_practice_plan( (array) ( $plan['round_2_info'] ?? array() ) ); // 25/12/2026: thi giảng – yêu cầu từng câu, kế hoạch ôn ?>
				<?php foreach ( $round2 as $i => $sec ) : ?>
					<div class="space-y-3" data-cvc-study-section="<?php echo esc_attr( (string) ( $sec['id'] ?? $i ) ); ?>" <?php echo 0 === $i ? '' : 'hidden'; ?>>
						<p class="text-sm text-ink font-semibold leading-snug"><?php echo esc_html( (string) ( $sec['title'] ?? '' ) ); ?></p>
						<?php $has_lessons = ! empty( $sec['books'] ) || ! empty( $sec['topics'] ); ?>
						<?php if ( ! empty( $sec['scope_items'] ) || ! empty( $sec['essay_sets'] ) ) : ?>
							<?php cvc_render_round2_practice_section( $sec, (array) ( $plan['round_2_info'] ?? array() ) ); ?>
						<?php elseif ( $has_lessons ) : ?>
							<?php cvc_render_round2_lessons( $sec, (array) ( $plan['round_2_info'] ?? array() ) ); ?>
						<?php elseif ( ! empty( $sec['exam'] ) ) : ?>
							<div class="grid sm:grid-cols-2 gap-3"><?php cvc_render_study_exam_link( (array) $sec['exam'], 'amber' ); ?></div>
						<?php else : ?>
							<p class="text-xs text-acc bg-acc-soft border border-acc-line rounded-xl px-3 py-2">Đề thi thử cho vị trí này đang được chuẩn bị: cần ít nhất 60 câu hỏi đã kiểm định từ đúng các văn bản dưới đây. Trong lúc chờ, bạn có thể luyện theo từng văn bản đã có câu hỏi.</p>
						<?php endif; ?>
						<?php cvc_render_study_docs( (array) ( $sec['documents'] ?? array() ) ); ?>
					</div>
				<?php endforeach; ?>
				<script>
				(function () {
					var sel = document.getElementById('cvc-study-position');
					if (!sel) return;
					var panels = document.querySelectorAll('[data-cvc-study-section]');
					var show = function (id) { panels.forEach(function (p) { p.hidden = p.getAttribute('data-cvc-study-section') !== id; }); };
					var saved = null;
					try { saved = window.localStorage.getItem('cvc-study-pos-' + location.pathname); } catch (e) {}
					if (saved && sel.querySelector('option[value="' + saved + '"]')) { sel.value = saved; show(saved); }
					sel.addEventListener('change', function () {
						show(sel.value);
						try { window.localStorage.setItem('cvc-study-pos-' + location.pathname, sel.value); } catch (e) {}
					});
				})();
				</script>
			</div>
		<?php endif; ?>

		<p class="text-[11px] text-ink-muted">Câu hỏi được soạn từ toàn văn chính thức, mỗi câu trích dẫn Điều cụ thể và đã qua kiểm tra độc lập. Danh mục chính thức là văn bản của Hội đồng tuyển dụng - hãy đối chiếu khi ôn.</p>
	</section>
	<?php
}

/**
 * 23/12/2026 (B1/B2): hình thức vòng 2 thi giảng (Hướng dẫn thí sinh) + nguồn danh mục vòng 2 ban hành riêng.
 */
function cvc_round2_level( string $code ): string {
	return strtoupper( (string) strtok( $code, '.' ) );
}

function cvc_render_round2_info( array $info ): void {
	if ( ! $info ) {
		return;
	}
	$p = is_array( $info['practice'] ?? null ) ? $info['practice'] : array();
	echo '<div class="text-xs text-ink-2 bg-white border border-slate-300 rounded-xl px-3 py-2.5 space-y-1">';
	$src = ! empty( $info['framework'] ) ? 'Khung vòng 2 do Công Viên Chức biên soạn (tham khảo – Hội đồng chưa công bố nội dung vòng 2)' : ( 'Danh mục vòng 2 theo ' . ( '' !== (string) ( $info['notice_number'] ?? '' ) ? 'văn bản ' . preg_replace( '/^số\s+/iu', '', (string) $info['notice_number'] ) : 'văn bản của Hội đồng tuyển dụng' ) . ( ! empty( $info['issued_date'] ) ? ' ngày ' . cvc_format_date_vn( (string) $info['issued_date'] ) : '' ) );
	echo '<p>' . esc_html( $src ) . ( ! empty( $info['source_url'] ) ? ' · <a class="text-acc hover:underline" href="' . esc_url( (string) $info['source_url'] ) . '" target="_blank" rel="noopener nofollow">văn bản gốc ↗</a>' : '' ) . '</p>';
	if ( $p ) {
		$bits = array( 'Thực hành giảng dạy' . ( ! empty( $p['draw'] ) ? ', ' . ( ! empty( $p['draw_label'] ) ? (string) $p['draw_label'] : 'bốc thăm 1 bài trong danh sách' ) : '' ) );
		if ( ! empty( $p['prep_minutes'] ) ) {
			$bits[] = 'chuẩn bị tối đa ' . (int) $p['prep_minutes'] . ' phút';
		}
		if ( ! empty( $p['teach_minutes_by_level'] ) && is_array( $p['teach_minutes_by_level'] ) ) {
			$lvn = array( 'MN' => 'mầm non', 'TH' => 'tiểu học', 'THCS' => 'THCS', 'THPT' => 'THPT' );
			$bits[] = 'thi tối đa ' . implode( ', ', array_map( static fn ( $k, $m ) => (int) $m . ' phút (' . ( $lvn[ $k ] ?? $k ) . ')', array_keys( $p['teach_minutes_by_level'] ), $p['teach_minutes_by_level'] ) );
		} elseif ( ! empty( $p['teach_minutes'] ) ) {
			$bits[] = 'giảng tối đa ' . (int) $p['teach_minutes'] . ' phút';
		}
		if ( ! empty( $p['judges'] ) ) {
			$bits[] = (int) $p['judges'] . ' giám khảo chấm độc lập';
		}
		if ( ! empty( $p['no_materials'] ) ) {
			$bits[] = 'không mang tài liệu, điện thoại vào phòng';
		}
		$src2 = (array) ( $p['source'] ?? array() );
		echo '<p><b>Hình thức vòng 2:</b> ' . esc_html( implode( '; ', $bits ) . '.' ) . ( ! empty( $src2['number'] ) ? ' <span class="text-ink-muted">(' . esc_html( ( ! empty( $src2['label'] ) ? (string) $src2['label'] : 'Hướng dẫn' ) . ' ' . $src2['number'] . ( ! empty( $src2['date'] ) ? ' ngày ' . cvc_format_date_vn( (string) $src2['date'] ) : '' ) ) . ')</span>' : '' ) . '</p>';
		if ( ! empty( $p['held'] ) ) {
			echo '<p class="text-acc font-semibold">' . esc_html( (string) ( $p['held_note'] ?? 'Vòng 2 đã thi.' ) ) . ' Danh sách bài được giữ lại để tham khảo cho các kỳ thi giảng sau.</p>';
		}
	}
	echo '<p class="text-ink-muted">Sách giáo khoa: đọc bản điện tử miễn phí trên taphuan.nxbgd.vn (NXB Giáo dục Việt Nam – dùng cho giảng dạy, học tập). Công Viên Chức chỉ liệt kê tên bài theo văn bản, không đăng lại nội dung sách.</p>';
	echo '</div>';
}

/**
 * 25/12/2026 (Khương Đình TB 31/TB-HĐTD): thi giảng 3 câu – yêu cầu từng câu (chép thông báo), kế hoạch ôn (Công Viên Chức soạn), lưu ý thí sinh.
 */
function cvc_render_round2_practice_plan( array $info ): void {
	$req   = is_array( $info['requirements'] ?? null ) ? $info['requirements'] : array();
	$plan  = is_array( $info['study_plan'] ?? null ) ? $info['study_plan'] : array();
	$notes = array_values( array_filter( (array) ( $info['candidate_notes'] ?? array() ), 'is_string' ) );
	$refs  = array_values( array_filter( (array) ( $info['references'] ?? array() ), 'is_string' ) );
	$p     = is_array( $info['practice'] ?? null ) ? $info['practice'] : array();
	if ( ! $req && ! $plan ) {
		return;
	}
	$lv_name = array( 'MN' => 'Mầm non', 'TH' => 'Tiểu học', 'THCS' => 'THCS' );
	// 26/12/2026: Lịch trình của tin đã có ngày thi vòng 2 -> hiện ngày đó, bỏ câu "Lịch thi chưa công bố" trong kế hoạch (chỉ hiển thị, không sửa dữ liệu).
	$sd   = (array) ( $GLOBALS['cvc_rd_dates'] ?? array() );
	$r2d  = (array) ( $sd[2] ?? array() );
	$r2tx = $r2d && empty( $p['held'] ) && function_exists( 'cvc_rd_dates_text' ) ? cvc_rd_dates_text( $r2d ) : '';
	if ( '' !== $r2tx && ! empty( $plan['intro'] ) ) {
		$plan['intro'] = trim( (string) preg_replace( '/^\s*Lịch thi(?: vòng 2)? chưa (?:được )?(?:công bố|có)[^.]*\.\s*/u', '', (string) $plan['intro'] ) );
	}
	echo '<div class="border border-slate-300 rounded-2xl bg-white p-4 space-y-3 text-sm text-ink-2" id="ke-hoach-on-thi-giang">';
	if ( '' !== $r2tx ) {
		echo '<p class="text-xs"><b>Ngày thi vòng 2:</b> ' . esc_html( $r2tx ) . ( 'plan' === ( $sd['src'] ?? '' ) ? ' (theo Lịch trình trong thông báo tuyển dụng; giờ và địa điểm của từng vị trí có trong thông báo danh sách thí sinh vòng 2).' : '.' ) . '</p>';
	}
	if ( ! empty( $p['teach_minutes_by_level'] ) ) {
		$t = array();
		foreach ( (array) $p['teach_minutes_by_level'] as $lv => $m ) {
			$t[] = ( $lv_name[ $lv ] ?? $lv ) . ' ' . (int) $m . ' phút';
		}
		echo '<p class="text-xs"><b>Thời gian thi tối đa theo cấp:</b> ' . esc_html( implode( ' · ', $t ) ) . '. Thang điểm ' . (int) ( $p['max_score'] ?? 100 ) . '.</p>';
	}
	foreach ( (array) ( $p['notes'] ?? array() ) as $n ) {
		echo '<p class="text-xs">' . esc_html( (string) $n ) . '</p>';
	}
	if ( $req ) {
		$by = (array) ( $p['by_level'] ?? array() );
		echo '<details class="group"><summary class="cursor-pointer font-bold text-ink">' . esc_html( ! empty( $info['framework'] ) ? 'Yêu cầu từng câu (Công Viên Chức biên soạn, tham khảo)' : ( 'lesson' === ( $p['mode'] ?? '' ) ? 'Yêu cầu của Hội đồng đối với bài thi giảng' : 'Yêu cầu của Hội đồng đối với từng câu' ) ) . '</summary><div class="mt-2 space-y-2 text-xs">';
		$shown = array();
		foreach ( $req as $lv => $list ) {
			$key = md5( wp_json_encode( $list ) . wp_json_encode( $by[ $lv ] ?? array() ) );
			if ( isset( $shown[ $key ] ) ) {
				$shown[ $key ][] = $lv_name[ $lv ] ?? $lv;
				continue;
			}
			$shown[ $key ] = array( $lv_name[ $lv ] ?? $lv );
		}
		foreach ( $shown as $key => $lvs ) {
			$lv   = array_search( $lvs[0], $lv_name, true ) ?: $lvs[0];
			$list = (array) ( $req[ $lv ] ?? array() );
			echo '<p class="font-bold">' . esc_html( implode( ', ', $lvs ) ) . '</p><ol class="list-decimal pl-5 space-y-1">';
			foreach ( $list as $i => $txt ) {
				$nm = (string) ( $by[ $lv ][ $i ]['name'] ?? '' );
				$pt = (int) ( $by[ $lv ][ $i ]['points'] ?? 0 );
				echo '<li>' . ( '' !== $nm ? '<b>' . esc_html( $nm . ( $pt ? ' (' . $pt . ' điểm)' : '' ) ) . ':</b> ' : '' ) . esc_html( (string) $txt ) . '</li>';
			}
			echo '</ol>';
		}
		echo '<p class="text-ink-muted">' . ( ! empty( $info['framework'] ) ? 'Công Viên Chức biên soạn – tham khảo, chờ Hội đồng công bố.' : 'Chép từ thông báo của Hội đồng.' ) . '</p></div></details>';
	}
	if ( $plan ) {
		echo '<div><p class="font-bold text-ink">Kế hoạch ôn thi giảng</p>';
		if ( ! empty( $plan['intro'] ) ) {
			echo '<p class="text-xs">' . esc_html( (string) $plan['intro'] ) . '</p>';
		}
		foreach ( (array) ( $plan['phases'] ?? array() ) as $ph ) {
			echo '<details class="mt-2"><summary class="cursor-pointer font-semibold text-ink">' . esc_html( (string) ( $ph['title'] ?? '' ) ) . '</summary><ul class="list-disc pl-5 mt-1 space-y-1 text-xs">';
			foreach ( (array) ( $ph['items'] ?? array() ) as $it ) {
				echo '<li>' . esc_html( (string) $it ) . '</li>';
			}
			echo '</ul></details>';
		}
		if ( ! empty( $plan['time_split'] ) ) {
			echo '<p class="text-xs mt-2"><b>Gợi ý chia thời gian khi thi (' . esc_html( 'lesson' === ( $p['mode'] ?? '' ) ? 'theo hoạt động của tiết giảng' : 'theo điểm từng câu' ) . '):</b></p><ul class="list-disc pl-5 text-xs">';
			foreach ( (array) $plan['time_split'] as $line ) {
				echo '<li>' . esc_html( (string) $line ) . '</li>';
			}
			echo '</ul>';
		}
		if ( ! empty( $plan['by'] ) ) {
			echo '<p class="text-[11px] text-ink-muted mt-2">' . esc_html( (string) $plan['by'] ) . '</p>';
		}
		if ( function_exists( 'cvc_tp_url' ) ) {
			echo '<p class="text-xs mt-1"><a class="text-acc font-bold hover:underline" href="' . esc_url( cvc_tp_url() ) . '">Mở Phòng tập giảng: bốc thăm, bấm giờ, nhận nhận xét →</a></p>';
		}
		echo '</div>';
	}
	if ( $refs ) {
		echo '<details><summary class="cursor-pointer font-bold text-ink">Tài liệu ôn tập theo thông báo</summary><ul class="list-disc pl-5 mt-1 space-y-1 text-xs">';
		foreach ( $refs as $r ) {
			echo '<li>' . esc_html( $r ) . '</li>';
		}
		echo '</ul></details>';
	}
	if ( $notes ) {
		echo '<details><summary class="cursor-pointer font-bold text-ink">Lưu ý đối với thí sinh</summary><ul class="list-disc pl-5 mt-1 space-y-1 text-xs">';
		foreach ( $notes as $n ) {
			echo '<li>' . esc_html( $n ) . '</li>';
		}
		echo '</ul></details>';
	}
	echo '</div>';
}

/** Một vị trí thi giảng: cấu trúc 3 câu, phạm vi ôn tập (phụ lục nguyên văn), đề luyện số 1–3. */
function cvc_render_round2_practice_section( array $sec, array $info ): void {
	$p     = is_array( $info['practice'] ?? null ) ? $info['practice'] : array();
	$lv    = cvc_round2_level( (string) ( $sec['code'] ?? '' ) );
	$parts = (array) ( $p['by_level'][ $lv ] ?? $p['by_level']['ALL'] ?? array() );
	if ( 1 === count( $parts ) ) {
		// 26/12/2026 (Kim Liên): thi giảng 1 tiết bốc thăm, không chia câu.
		echo '<p class="text-xs text-ink-2"><b>Bài thi của vị trí này:</b> ' . esc_html( (string) $parts[0]['name'] . ' (' . (int) $parts[0]['points'] . ' điểm)' ) . '.</p>';
	} elseif ( $parts ) {
		$i = 0;
		echo '<p class="text-xs text-ink-2"><b>Cấu trúc bài thi của vị trí này:</b> ' . esc_html( implode( ' + ', array_map( static function ( $x ) use ( &$i ) { $i++; return 'Câu ' . $i . ' ' . (string) $x['name'] . ' (' . (int) $x['points'] . ' điểm)'; }, $parts ) ) ) . '.</p>';
	}
	$sets = array_values( array_filter( (array) ( $sec['essay_sets'] ?? array() ), static fn ( $x ) => ! empty( $x['slug'] ) ) );
	if ( $sets && function_exists( 'cvc_essay_set_url' ) ) {
		echo '<div class="flex flex-wrap items-center gap-2"><span class="text-xs font-bold text-ink-2">Đề luyện thi giảng (có hướng dẫn, biểu điểm):</span>';
		foreach ( $sets as $x ) {
			echo '<a class="text-xs font-bold text-acc border border-acc-line bg-acc-soft rounded-lg px-2.5 py-1 hover:underline" href="' . esc_url( cvc_essay_set_url( (string) $x['slug'] ) ) . '">Đề ' . (int) $x['variant'] . '</a>';
		}
		echo '</div><p class="text-[11px] text-ink-muted">' . ( ! empty( $info['framework'] ) ? 'Đề do Công Viên Chức biên soạn theo khung tham khảo, đã qua kiểm tra – là đề luyện tập, không phải đề của Hội đồng.' : 'Đề do Công Viên Chức biên soạn theo phạm vi ôn tập và cấu trúc trong thông báo, đã qua kiểm tra – là đề luyện tập, không phải đề của Hội đồng.' ) . '</p>';
	} else {
		echo '<p class="text-xs text-ink-muted">Đề luyện thi giảng của vị trí này đang được soạn và kiểm tra.</p>';
	}
	$items = array_values( array_filter( (array) ( $sec['scope_items'] ?? array() ), 'is_array' ) );
	if ( $items ) {
		echo '<details class="border border-slate-300 rounded-2xl bg-white px-4 py-2.5" open><summary class="cursor-pointer text-sm font-bold text-ink">Phạm vi ôn tập (phụ lục, chép nguyên văn)</summary><ul class="rd-vb list-disc pl-5 mt-2 space-y-1.5 text-xs text-ink-2">';
		foreach ( $items as $it ) {
			$cau = array_map( 'intval', (array) ( $it['cau'] ?? array() ) );
			if ( array( 3 ) === $cau ) {
				continue; // dòng tình huống (Câu 3) đã có ở yêu cầu từng câu
			}
			$txt = (string) ( $it['text'] ?? '' );
			$tag = 'MN' === $lv && array( 2 ) === $cau ? ' <span class="text-[10px] text-ink-muted">(chỉ Câu 2)</span>' : '';
			// 26/12/2026: "Tiêu đề – nội dung" -> tiêu đề đậm; ý "+" xuống dòng (cvc_syl_fmt).
			if ( preg_match( '/^(.{2,80}?) – (.*)$/us', $txt, $m ) ) {
				echo '<li><b class="rd-fh">' . esc_html( $m[1] ) . ':</b> ' . ( function_exists( 'cvc_syl_fmt' ) ? cvc_syl_fmt( $m[2], 1 ) : esc_html( $m[2] ) ) . $tag . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput
			} else {
				echo '<li>' . ( function_exists( 'cvc_syl_fmt' ) ? cvc_syl_fmt( $txt ) : esc_html( $txt ) ) . $tag . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
		}
		echo '</ul></details>';
	}
}

/** So sánh bỏ dấu câu / khoảng trắng (ẩn dòng chủ đề trùng tên bài). */
function cvc_round2_same( string $a, string $b ): bool {
	$k = static fn ( string $s ): string => (string) preg_replace( '/[^\p{L}\p{N}]+/u', '', mb_strtolower( $s ) );
	return $k( $a ) === $k( $b );
}

function cvc_render_round2_lessons( array $sec, array $info ): void {
	$p     = is_array( $info['practice'] ?? null ) ? $info['practice'] : array();
	$lv    = cvc_round2_level( (string) ( $sec['code'] ?? '' ) );
	$parts = (array) ( $p['by_level'][ $lv ] ?? $p['by_level']['ALL'] ?? array() );
	if ( $parts ) {
		echo '<p class="text-xs text-ink-2"><b>Cấu trúc bài thi của vị trí này:</b> ' . esc_html( implode( ' + ', array_map( static fn ( $x ) => (string) $x['name'] . ' ' . (int) $x['points'] . ' điểm', $parts ) ) ) . '.</p>';
	}
	echo '<p class="text-xs text-ink-muted">' . esc_html( (int) ( $sec['lesson_count'] ?? 0 ) . ' bài / đề tài trong danh sách bốc thăm.' ) . '</p>';
	foreach ( (array) ( $sec['books'] ?? array() ) as $b ) {
		$series = trim( (string) preg_replace( '/^bộ sách\s+/iu', '', (string) ( $b['series'] ?? '' ) ) );
		echo '<div class="border border-slate-300 rounded-2xl bg-white overflow-hidden">';
		echo '<div class="px-4 py-2.5 bg-slate-50 flex flex-wrap items-baseline justify-between gap-2"><span class="text-sm font-bold text-ink">' . esc_html( (string) ( $b['book'] ?? '' ) ) . ( '' !== $series ? ' <span class="text-[11px] font-normal text-ink-muted">· ' . esc_html( $series ) . '</span>' : '' ) . '</span>';
		if ( ! empty( $b['url'] ) ) {
			echo '<a class="text-[11px] font-bold text-acc hover:underline" href="' . esc_url( (string) $b['url'] ) . '" target="_blank" rel="noopener nofollow">' . esc_html( ! empty( $b['url_exact'] ) ? 'Đọc sách trên taphuan ↗' : 'Tìm sách lớp ' . (int) ( $b['grade'] ?? 0 ) . ' trên taphuan ↗' ) . '</a>';
		}
		echo '</div><ol class="divide-y divide-slate-200">';
		foreach ( (array) ( $b['lessons'] ?? array() ) as $l ) {
			$note = (string) ( $l['note'] ?? '' );
			if ( preg_match( '/^sách giáo khoa/iu', $note ) ) {
				$note = '';
			}
			$ttl  = '' !== (string) ( $l['title'] ?? '' ) ? (string) $l['title'] : (string) ( $l['toc_title'] ?? '' );
			$unit = trim( (string) ( $l['unit'] ?? '' ) );
			if ( '' !== $unit && cvc_round2_same( $unit, (string) ( $l['label'] ?? '' ) . ' ' . $ttl ) ) {
				$unit = '';
			}
			echo '<li class="px-4 py-2 text-sm text-ink"><b>' . esc_html( (string) ( $l['label'] ?? '' ) ) . '</b>' . ( '' !== $ttl ? ': ' . esc_html( $ttl ) : '' );
			echo ! empty( $l['volume'] ) ? ' <span class="text-[11px] text-ink-muted">(' . esc_html( (string) $l['volume'] ) . ')</span>' : '';
			echo ! empty( $l['page'] ) ? ' <span class="text-[11px] text-ink-muted">· trang ' . esc_html( (string) $l['page'] ) . '</span>' : '';
			echo '' !== $unit ? '<span class="block text-[11px] text-ink-muted mt-0.5">' . esc_html( $unit ) . '</span>' : '';
			echo '' !== $note ? '<span class="block text-[11px] text-ink-muted mt-0.5">' . esc_html( $note ) . '</span>' : '';
			// 23/12/2026 (VIỆC 3): câu chuyên môn & tình huống theo bài (Công Viên Chức biên soạn theo YCCĐ) -> trang viết + AI chấm.
			$lq = is_array( $l['lq'] ?? null ) ? $l['lq'] : array();
			if ( function_exists( 'cvc_eg_url' ) && ( ! empty( $lq['cm'] ) || ! empty( $lq['th'] ) ) ) {
				$links = array();
				foreach ( array( 'cm' => 'chuyên môn', 'th' => 'tình huống' ) as $k => $name ) {
					if ( ! empty( $lq[ $k ] ) ) {
						$links[] = '<a class="font-bold text-acc hover:underline" href="' . esc_url( cvc_eg_url( 0, '', (int) $lq[ $k ] ) ) . '" rel="nofollow">' . esc_html( $name ) . '</a>';
					}
				}
				echo '<span class="block text-[11px] text-ink-muted mt-1" title="Câu luyện do Công Viên Chức biên soạn theo yêu cầu cần đạt, không phải đề của Hội đồng">✎ Câu chuyên môn &amp; tình huống của bài này: ' . implode( ' · ', $links ) . ' <span class="text-ink-muted">(câu luyện do Công Viên Chức biên soạn, không phải đề của Hội đồng)</span></span>';
			}
			echo '</li>';
		}
		echo '</ol></div>';
	}
	foreach ( (array) ( $sec['topics'] ?? array() ) as $g ) {
		echo '<div class="border border-slate-300 rounded-2xl bg-white overflow-hidden">';
		echo '<div class="px-4 py-2.5 bg-slate-50 text-sm font-bold text-ink">' . esc_html( '' !== (string) ( $g['group'] ?? '' ) ? (string) $g['group'] : 'Đề tài' ) . '</div><ul class="divide-y divide-slate-200">';
		foreach ( (array) ( $g['items'] ?? array() ) as $it ) {
			echo '<li class="px-4 py-2 text-sm text-ink">' . esc_html( (string) ( $it['title'] ?? '' ) ) . '</li>';
		}
		echo '</ul></div>';
	}
	if ( ! empty( $sec['documents'] ) ) {
		echo '<p class="text-xs font-bold text-ink-2">Văn bản trong nội dung ôn tập của vị trí này</p>';
		cvc_render_study_docs( (array) $sec['documents'] );
	}
	if ( function_exists( 'cvc_tp_url' ) && ! empty( $sec['practice_key'] ) ) {
		echo '<p><a class="inline-block text-sm font-bold px-4 py-2 rounded-xl bg-acc text-white hover:opacity-90" href="' . esc_url( add_query_arg( 'vt', (int) ( $sec['id'] ?? 0 ), cvc_tp_url( (string) $sec['practice_key'] ) ) ) . '">' . esc_html( ! empty( $p['held'] ) ? 'Thi thử giảng với danh sách bài này (tham khảo)' : 'Bốc thăm 1 bài và thi thử giảng ngay' ) . '</a></p>';
	}
}

/**
 * "Can cu phap ly" cua dot tuyen dung.
 */
function cvc_render_recruitment_legal_basis( array $basis ): void {
	if ( empty( $basis ) ) {
		return;
	}
	?>
	<div class="border-t border-slate-300 pt-4 space-y-2" id="can-cu-phap-ly">
		<h3 class="text-sm font-bold text-ink">Căn cứ pháp lý của đợt tuyển</h3>
		<ul class="space-y-1.5 text-xs">
			<?php foreach ( $basis as $b ) : ?>
				<li class="flex flex-wrap items-baseline gap-x-2">
					<span class="text-acc shrink-0"><?php echo esc_html( (string) ( $b['number'] ?? '' ) ); ?></span>
					<?php if ( ! empty( $b['slug'] ) ) : ?>
						<a class="text-ink hover:text-emerald-800" href="<?php echo esc_url( cvc_legal_document_url( (string) $b['slug'] ) ); ?>"><?php echo esc_html( (string) ( $b['title'] ?? '' ) ); ?></a>
					<?php else : ?>
						<span class="text-ink-2"><?php echo esc_html( (string) ( $b['title'] ?? '' ) ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
}

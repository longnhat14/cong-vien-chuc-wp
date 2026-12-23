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
						<option value="<?php echo esc_attr( (string) ( $sec['id'] ?? $i ) ); ?>"><?php echo esc_html( trim( ( ! empty( $sec['code'] ) && empty( $sec['lesson_count'] ) ? $sec['code'] . '. ' : '' ) . wp_trim_words( (string) ( $sec['title'] ?? '' ), 26 ) ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php cvc_render_round2_info( (array) ( $plan['round_2_info'] ?? array() ) ); ?>
				<?php foreach ( $round2 as $i => $sec ) : ?>
					<div class="space-y-3" data-cvc-study-section="<?php echo esc_attr( (string) ( $sec['id'] ?? $i ) ); ?>" <?php echo 0 === $i ? '' : 'hidden'; ?>>
						<p class="text-sm text-ink font-semibold leading-snug"><?php echo esc_html( (string) ( $sec['title'] ?? '' ) ); ?></p>
						<?php $has_lessons = ! empty( $sec['books'] ) || ! empty( $sec['topics'] ); ?>
						<?php if ( $has_lessons ) : ?>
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
	$src = 'Danh mục vòng 2 theo ' . ( '' !== (string) ( $info['notice_number'] ?? '' ) ? 'văn bản ' . preg_replace( '/^số\s+/iu', '', (string) $info['notice_number'] ) : 'văn bản của Hội đồng tuyển dụng' ) . ( ! empty( $info['issued_date'] ) ? ' ngày ' . cvc_format_date_vn( (string) $info['issued_date'] ) : '' );
	echo '<p>' . esc_html( $src ) . ( ! empty( $info['source_url'] ) ? ' · <a class="text-acc hover:underline" href="' . esc_url( (string) $info['source_url'] ) . '" target="_blank" rel="noopener nofollow">văn bản gốc ↗</a>' : '' ) . '</p>';
	if ( $p ) {
		$bits = array( 'Thực hành giảng dạy' . ( ! empty( $p['draw'] ) ? ', bốc thăm 1 bài trong danh sách' : '' ) );
		if ( ! empty( $p['prep_minutes'] ) ) {
			$bits[] = 'chuẩn bị tối đa ' . (int) $p['prep_minutes'] . ' phút';
		}
		if ( ! empty( $p['teach_minutes'] ) ) {
			$bits[] = 'giảng tối đa ' . (int) $p['teach_minutes'] . ' phút';
		}
		if ( ! empty( $p['judges'] ) ) {
			$bits[] = (int) $p['judges'] . ' giám khảo chấm độc lập';
		}
		if ( ! empty( $p['no_materials'] ) ) {
			$bits[] = 'không mang tài liệu, điện thoại vào phòng';
		}
		$src2 = (array) ( $p['source'] ?? array() );
		echo '<p><b>Hình thức vòng 2:</b> ' . esc_html( implode( '; ', $bits ) . '.' ) . ( ! empty( $src2['number'] ) ? ' <span class="text-ink-muted">(' . esc_html( 'Hướng dẫn ' . $src2['number'] . ( ! empty( $src2['date'] ) ? ' ngày ' . cvc_format_date_vn( (string) $src2['date'] ) : '' ) ) . ')</span>' : '' ) . '</p>';
		if ( ! empty( $p['held'] ) ) {
			echo '<p class="text-acc font-semibold">' . esc_html( (string) ( $p['held_note'] ?? 'Vòng 2 đã thi.' ) ) . ' Danh sách bài được giữ lại để tham khảo cho các kỳ thi giảng sau.</p>';
		}
	}
	echo '<p class="text-ink-muted">Sách giáo khoa: đọc bản điện tử miễn phí trên taphuan.nxbgd.vn (NXB Giáo dục Việt Nam – dùng cho giảng dạy, học tập). Công Viên Chức chỉ liệt kê tên bài theo văn bản, không đăng lại nội dung sách.</p>';
	echo '</div>';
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

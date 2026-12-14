<?php

defined( 'ABSPATH' ) || exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

class OWC_CCHub_Browse_Widget extends Widget_Base {

	public function get_name() { return 'owc_cchub_browse'; }
	public function get_title() { return __( 'ccHub Browse', 'owbn-archivist' ); }
	public function get_icon() { return 'eicon-table'; }
	public function get_categories() { return array( 'owbn-oat' ); }
	public function get_keywords() { return array( 'cchub', 'custom', 'content', 'browse', 'table' ); }
	public function get_style_depends() { return array( 'owc-oat-client' ); }
	public function get_script_depends() { return array( 'owc-oat-frontend' ); }

	protected function register_controls() {
		$this->start_controls_section( 'content', array(
			'label' => __( 'Settings', 'owbn-archivist' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );
		$this->add_control( 'per_page', array(
			'label'   => __( 'Items per page', 'owbn-archivist' ),
			'type'    => Controls_Manager::NUMBER,
			'default' => 25,
			'min'     => 10,
			'max'     => 100,
		) );
		$this->add_control( 'categories_url', array(
			'label'   => __( 'Back to Categories URL', 'owbn-archivist' ),
			'type'    => Controls_Manager::TEXT,
			'default' => '/cchub/',
		) );
		$this->end_controls_section();
	}

	protected function render() {
		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			echo '<div style="padding:20px;border:1px dashed #ccc;text-align:center;">ccHub Browse Table — reads ?type= from URL</div>';
			return;
		}

		$settings  = $this->get_settings_for_display();
		$per_page  = absint( $settings['per_page'] ) ?: 25;
		$cat_url   = $settings['categories_url'] ?: '/cchub/';
		$type      = isset( $_GET['type'] ) ? sanitize_text_field( $_GET['type'] ) : '';

		// ?entry=N: one approved item on its own page, the same public fields as the pop-up, so a link to it works for
		// anyone (the request page is only for people with a part in the request).
		$entry_id = isset( $_GET['entry'] ) ? absint( $_GET['entry'] ) : 0;
		$missing  = false;
		if ( $entry_id ) {
			$entry = function_exists( 'owc_oat_get_cchub_entry' ) ? owc_oat_get_cchub_entry( $entry_id ) : null;
			if ( is_array( $entry ) && ! empty( $entry['id'] ) && function_exists( 'owc_cchub_render_entry_html' ) ) {
				$this->render_entry( $entry, $type, $cat_url );
				return;
			}
			$missing = true;
		}

		// Fetch via API wrapper (supports local + remote mode).
		$items = function_exists( 'owc_oat_get_cchub_browse' )
			? owc_oat_get_cchub_browse( $type )
			: array();

		if ( is_wp_error( $items ) ) {
			$items = array();
		}

		$is_bm = strpos( strtolower( $type ), 'blood magic' ) !== false;
		$title  = $type ?: 'All Custom Content';
		?>
		<div class="cchub-browse">
			<p><a href="<?php echo esc_url( $cat_url ); ?>">&larr; All Categories</a></p>
			<?php if ( $missing ) : ?>
				<p class="cchub-entry-missing" style="padding:8px 12px;background:#fcf0f1;border:1px solid #f0c5c9;border-radius:4px;"><?php esc_html_e( 'That custom content is not in ccHub: only approved custom content shows here.', 'owbn-archivist' ); ?></p>
			<?php endif; ?>
			<h3><?php echo esc_html( $title ); ?> <span style="color:#888;">(<?php echo count( $items ); ?>)</span></h3>

			<div style="display:flex;gap:12px;margin:8px 0;align-items:center;">
				<input type="text" class="cchub-search" placeholder="Search by name..." style="flex:1;max-width:400px;padding:4px 8px;">
				<span class="cchub-page-info" style="color:#888;"></span>
				<button type="button" class="cchub-prev" style="padding:2px 8px;">&laquo; Prev</button>
				<button type="button" class="cchub-next" style="padding:2px 8px;">Next &raquo;</button>
			</div>

			<table class="cchub-table" style="width:100%;border-collapse:collapse;font-size:0.9em;">
				<thead>
					<tr style="background:#f5f5f5;">
						<th data-sort="name" style="text-align:left;padding:6px 8px;border-bottom:2px solid #ddd;cursor:pointer;">Name</th>
						<?php if ( $is_bm ) : ?>
							<th data-sort="bm_cat" style="text-align:left;padding:6px 8px;border-bottom:2px solid #ddd;cursor:pointer;">Tradition</th>
						<?php endif; ?>
						<th data-sort="xp" style="text-align:center;padding:6px 8px;border-bottom:2px solid #ddd;cursor:pointer;width:60px;">XP</th>
						<th data-sort="coord" style="text-align:left;padding:6px 8px;border-bottom:2px solid #ddd;cursor:pointer;">Coordinator</th>
					</tr>
				</thead>
				<tbody></tbody>
			</table>

			<!-- Modal overlay -->
			<div class="cchub-modal-overlay" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.6);z-index:9999;overflow-y:auto;-webkit-overflow-scrolling:touch;">
				<div class="cchub-modal" style="background:#fff;max-width:960px;width:90%;margin:20px auto;border-radius:8px;padding:24px;position:relative;box-sizing:border-box;">
					<div style="display:flex;justify-content:flex-end;gap:12px;margin-bottom:8px;">
						<a class="cchub-modal-newtab" href="#" target="_blank" style="font-size:13px;color:#2271b1;text-decoration:none;">Open in new tab &#x29C9;</a>
						<button class="cchub-modal-close" style="font-size:1.5em;background:none;border:none;cursor:pointer;line-height:1;">&times;</button>
					</div>
					<div class="cchub-modal-content"></div>
				</div>
			</div>

			<script type="application/json" class="cchub-data"><?php echo wp_json_encode( $items ); ?></script>
			<script>
			(function(){
				var items = JSON.parse(document.querySelector('.cchub-data').textContent);
				var perPage = <?php echo $per_page; ?>;
				var isBM = <?php echo $is_bm ? 'true' : 'false'; ?>;
				var filtered = items;
				var page = 0;
				var sortCol = 'name';
				var sortAsc = true;
				var tbody = document.querySelector('.cchub-table tbody');
				var search = document.querySelector('.cchub-search');
				var pageInfo = document.querySelector('.cchub-page-info');
				var ajaxUrl = '<?php echo admin_url( "admin-ajax.php" ); ?>';
				var nonce = '<?php echo wp_create_nonce( "owc_oat_nonce" ); ?>';
				var langPrefix = '<?php echo function_exists( "owc_oat_localize_url" ) ? esc_js( rtrim( owc_oat_localize_url( "/" ), "/" ) ) : ""; ?>';
				var listType = <?php echo wp_json_encode( $type ); ?>;

				function renderPage() {
					var start = page * perPage;
					var end = Math.min(start + perPage, filtered.length);
					var html = '';
					for (var i = start; i < end; i++) {
						var it = filtered[i];
						html += '<tr class="cchub-row" data-id="' + it.id + '" style="cursor:pointer;border-bottom:1px solid #eee;">'
							+ '<td style="padding:5px 8px;">' + it.name + '</td>';
						if (isBM) html += '<td style="padding:5px 8px;">' + (it.bm_cat||'') + '</td>';
						html += '<td style="padding:5px 8px;text-align:center;">' + (it.xp||'') + '</td>'
							+ '<td style="padding:5px 8px;">' + (it.coord||'') + '</td>'
							+ '</tr>';
					}
					tbody.innerHTML = html;
					var totalPages = Math.ceil(filtered.length / perPage);
					pageInfo.textContent = (filtered.length > 0) ? 'Page ' + (page+1) + ' of ' + totalPages + ' (' + filtered.length + ' items)' : 'No results';

					// Row click → modal
					tbody.querySelectorAll('.cchub-row').forEach(function(row) {
						row.addEventListener('click', function() { openModal(parseInt(this.getAttribute('data-id'))); });
					});
				}

				function sortItems() {
					filtered.sort(function(a, b) {
						var av = (a[sortCol]||'').toString().toLowerCase();
						var bv = (b[sortCol]||'').toString().toLowerCase();
						if (sortCol === 'xp') { av = parseInt(av)||0; bv = parseInt(bv)||0; return sortAsc ? av-bv : bv-av; }
						if (av < bv) return sortAsc ? -1 : 1;
						if (av > bv) return sortAsc ? 1 : -1;
						return 0;
					});
				}

				search.addEventListener('input', function() {
					var term = this.value.toLowerCase();
					filtered = items.filter(function(it) {
						return !term || it.name.toLowerCase().indexOf(term) !== -1 || (it.bm_cat||'').toLowerCase().indexOf(term) !== -1;
					});
					page = 0;
					sortItems();
					renderPage();
				});

				document.querySelector('.cchub-prev').addEventListener('click', function() { if (page > 0) { page--; renderPage(); } });
				document.querySelector('.cchub-next').addEventListener('click', function() { if ((page+1)*perPage < filtered.length) { page++; renderPage(); } });

				document.querySelectorAll('.cchub-table th[data-sort]').forEach(function(th) {
					th.addEventListener('click', function() {
						var col = this.getAttribute('data-sort');
						if (sortCol === col) { sortAsc = !sortAsc; } else { sortCol = col; sortAsc = true; }
						sortItems();
						page = 0;
						renderPage();
					});
				});

				// Modal
				var overlay = document.querySelector('.cchub-modal-overlay');
				var modalContent = document.querySelector('.cchub-modal-content');

				function nl2br(str) {
					if (!str) return '';
					// Line breaks typed as plain text show, beside any HTML (newlines between tags are layout, not text).
					return String(str).replace(/\r\n?/g, '\n').replace(/>\s*\n\s*</g, '><').replace(/\n/g, '<br>');
				}

				// Detect current language slug from URL path (e.g. '/pt/...' → 'pt').
				// Empty for the default language.
				function currentLangSlug() {
					var m = window.location.pathname.match(/^\/([a-z]{2}(?:-[a-z]{2})?)\//i);
					return m ? m[1] : '';
				}

				function openModal(entryId) {
					modalContent.innerHTML = '<p style="text-align:center;">Loading...</p>';
					overlay.style.display = '';
					// "Open in new tab": this page showing just the item (?entry=), which anyone can open.
					var newtabLink = overlay.querySelector('.cchub-modal-newtab');
					if (newtabLink) {
						newtabLink.href = window.location.pathname + '?' + (listType ? 'type=' + encodeURIComponent(listType) + '&' : '') + 'entry=' + entryId;
					}

					var xhr = new XMLHttpRequest();
					xhr.open('POST', ajaxUrl);
					xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
					xhr.onload = function() {
						if (xhr.status !== 200) { modalContent.innerHTML = '<p>Error loading entry.</p>'; return; }
						var resp = JSON.parse(xhr.responseText);
						if (!resp.success) { modalContent.innerHTML = '<p>Entry not found.</p>'; return; }
						var d = resp.data;

						// Server now returns pre-translated HTML in d.html. Use it directly
						// so the modal matches the page's current language.
						if (d && typeof d.html === 'string' && d.html.length) {
							modalContent.innerHTML = d.html;
							return;
						}

						// Legacy fallback: build HTML client-side from raw fields. Only fires
						// against an older server that hasn't been updated yet.
						var html = '<h2>' + (d.content_name||'') + '</h2>';
						html += '<table style="width:100%;border-collapse:collapse;margin:12px 0;">';
						if (d.content_type) html += '<tr><td style="padding:3px 8px;font-weight:bold;width:150px;">Category</td><td>' + d.content_type + '</td></tr>';
						if (d.blood_magic_category) html += '<tr><td style="padding:3px 8px;font-weight:bold;">Tradition</td><td>' + d.blood_magic_category + '</td></tr>';
						if (d.xp_cost) html += '<tr><td style="padding:3px 8px;font-weight:bold;">XP Cost</td><td>' + d.xp_cost + '</td></tr>';
						if (d.coordinator_genre) html += '<tr><td style="padding:3px 8px;font-weight:bold;">Coordinator</td><td><a href="' + langPrefix + '/coordinator-detail/?slug=' + d.coordinator_genre + '" target="_blank" style="text-decoration:underline;">' + (d.coordinator_title||d.coordinator_genre) + ' &#x29C9;</a></td></tr>';
						if (d.chronicle_slug) html += '<tr><td style="padding:3px 8px;font-weight:bold;">Source Chronicle</td><td><a href="' + langPrefix + '/chronicle-detail/?slug=' + d.chronicle_slug + '" target="_blank" style="text-decoration:underline;">' + (d.chronicle_title||d.chronicle_slug) + ' &#x29C9;</a></td></tr>';
						if (d.source_hst) html += '<tr><td style="padding:3px 8px;font-weight:bold;">Source HST</td><td>' + d.source_hst + '</td></tr>';
						if (d.archival_date) html += '<tr><td style="padding:3px 8px;font-weight:bold;">Archival Date</td><td>' + d.archival_date + '</td></tr>';
						html += '</table>';

						if (d.discipline_requirements) {
							try {
								var reqs = JSON.parse(d.discipline_requirements);
								if (reqs.length) {
									html += '<h4>Discipline Requirements</h4><table style="width:100%;border-collapse:collapse;">';
									html += '<tr><th style="text-align:left;padding:3px 8px;border-bottom:1px solid #ddd;">Discipline</th><th style="text-align:center;padding:3px 8px;border-bottom:1px solid #ddd;">Level</th></tr>';
									reqs.forEach(function(r) { html += '<tr><td style="padding:3px 8px;">' + r.name + '</td><td style="text-align:center;padding:3px 8px;">' + r.level + '</td></tr>'; });
									html += '</table>';
								}
							} catch(e) {}
						}

						if (d.teachable_abilities) {
							try {
								var ta = JSON.parse(d.teachable_abilities);
								if (ta.length) html += '<p><strong>Teachable Abilities:</strong> ' + ta.join(', ') + '</p>';
							} catch(e) {}
						}

						if (d.met_rules) {
							html += '<h4>MET Mechanics</h4><div style="padding:8px;background:#f9f9f9;border:1px solid #eee;border-radius:4px;">' + nl2br(d.met_rules) + '</div>';
						}

						if (d.summary) {
							html += '<h4>Summary</h4><div style="padding:8px;background:#f9f9f9;border:1px solid #eee;border-radius:4px;">' + nl2br(d.summary) + '</div>';
						}

						modalContent.innerHTML = html;
					};
					xhr.send('action=owc_cchub_get_entry&nonce=' + nonce + '&entry_id=' + entryId + '&lang=' + encodeURIComponent(currentLangSlug()));
				}

				overlay.addEventListener('click', function(e) { if (e.target === overlay) overlay.style.display = 'none'; });
				document.querySelector('.cchub-modal-close').addEventListener('click', function() { overlay.style.display = 'none'; });
				document.addEventListener('keydown', function(e) { if (e.key === 'Escape') overlay.style.display = 'none'; });

				sortItems();
				renderPage();
			})();
			</script>
		</div>
		<?php
	}

	/**
	 * One approved ccHub item on its own page: the pop-up's content in the same white box, with links back to its
	 * category and to all categories.
	 *
	 * @param array  $entry   Public fields from owc_oat_get_cchub_entry().
	 * @param string $type    Category the link came from ('' when none).
	 * @param string $cat_url All Categories URL.
	 */
	private function render_entry( array $entry, $type, $cat_url ) {
		$list_type = '' !== $type ? $type : (string) ( $entry['content_type'] ?? '' );
		$list_url  = remove_query_arg( 'entry' );
		if ( '' === $type && '' !== $list_type ) {
			$list_url = add_query_arg( 'type', rawurlencode( $list_type ), $list_url );
		}
		$lang_prefix = function_exists( 'owc_oat_localize_url' ) ? rtrim( owc_oat_localize_url( '/' ), '/' ) : '';
		?>
		<div class="cchub-browse cchub-entry-page">
			<p>
				<a href="<?php echo esc_url( $cat_url ); ?>">&larr; All Categories</a>
				&middot;
				<a class="cchub-entry-back" href="<?php echo esc_url( $list_url ); ?>">&larr; <?php echo esc_html( '' !== $list_type ? $list_type : 'All Custom Content' ); ?></a>
			</p>
			<div class="cchub-entry" style="background:#fff;max-width:960px;border-radius:8px;padding:24px;box-sizing:border-box;">
				<?php echo owc_cchub_render_entry_html( $entry, $lang_prefix ); // Built from escaped parts. ?>
			</div>
		</div>
		<?php
	}
}

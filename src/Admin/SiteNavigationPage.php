<?php
/**
 * PublishRank → Site Navigation: important pages, their audit, the homepage navigation schema preview,
 * breadcrumb trails and orphaned content.
 *
 * @package PublishRankSEO
 */
namespace PublishRankSEO\Admin;

use PublishRankSEO\Core\Branding;
use PublishRankSEO\SEO\SiteNavigation;

defined( 'ABSPATH' ) || exit;

final class SiteNavigationPage {
	const SLUG   = 'publishrank-site-navigation';
	const ACTION = 'publishrank_site_navigation_save';

	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ), 31 );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	public function menu() {
		add_submenu_page( Branding::MENU_SLUG, __( 'Site Navigation SEO', 'publishrank' ), __( 'Site Navigation', 'publishrank' ), 'publishrank_manage_navigation', self::SLUG, array( $this, 'render' ) );
	}

	public function assets() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( self::SLUG !== $page ) {
			return;
		}
		ModuleUi::enqueue();
		$js = PUBLISHRANK_SEO_PATH . 'assets/js/site-navigation.js';
		wp_enqueue_script( 'publishrank-site-navigation', Branding::asset_url( 'js/site-navigation.js' ), array(), Branding::version() . '.' . ( file_exists( $js ) ? (string) filemtime( $js ) : '0' ), true );
		$pages = array();
		foreach ( get_pages( array( 'post_status' => 'publish', 'number' => 300 ) ) as $p ) {
			$pages[ (int) $p->ID ] = array( 'title' => wp_strip_all_tags( get_the_title( $p ) ), 'url' => (string) get_permalink( $p ), 'live' => '' === SiteNavigation::post_block_reason( $p ) );
		}
		$menus = array();
		foreach ( wp_get_nav_menus() as $menu ) {
			$rows = array();
			foreach ( SiteNavigation::resolve_group( array( 'source' => 'menu', 'menu' => (int) $menu->term_id, 'items' => array() ) ) as $row ) {
				$rows[] = array( 'name' => $row['name'], 'url' => $row['url'], 'depth' => $row['depth'], 'live' => $row['live'], 'reason' => $row['reason'] );
			}
			$menus[ (int) $menu->term_id ] = $rows;
		}
		wp_localize_script(
			'publishrank-site-navigation',
			'prxNav',
			array(
				'max'       => SiteNavigation::MAX_ITEMS,
				'maxGroups' => SiteNavigation::MAX_GROUPS,
				'maxDepth'  => SiteNavigation::MAX_DEPTH,
				'home'      => home_url( '/' ),
				'pages'     => $pages,
				'menus'     => $menus,
				'i18n'      => array(
					'dupe'      => __( 'This address is already in this navigation group.', 'publishrank' ),
					'badUrl'    => __( 'This is not a valid address. Use a full address such as https://example.com/page or a path such as /contact.', 'publishrank' ),
					'noName'    => __( 'Give this custom link a name.', 'publishrank' ),
					'fix'       => __( 'Fix the highlighted rows, then save again.', 'publishrank' ),
					'full'      => __( 'This group is full. Remove an item to add another.', 'publishrank' ),
					'pickPage'  => __( 'Choose a page first.', 'publishrank' ),
					'empty'     => __( 'Nothing is added to the homepage until a group has at least one item that visitors can open.', 'publishrank' ),
					'off'       => __( 'Homepage navigation schema is switched off.', 'publishrank' ),
					'unsaved'   => __( 'Not saved yet', 'publishrank' ),
					'groupName' => __( 'Site navigation', 'publishrank' ),
					'moved'     => __( 'Moved to position %1$d of %2$d.', 'publishrank' ),
					'menuEmpty' => __( 'This menu has no items yet.', 'publishrank' ),
					'noMenu'    => __( 'Choose a WordPress menu.', 'publishrank' ),
					'leftOut'   => __( 'left out', 'publishrank' ),
				),
			)
		);
	}

	public function save() {
		AdminAssets::guard( self::ACTION, 'publishrank_manage_navigation' );
		check_admin_referer( self::ACTION );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Every value is cleaned by SiteNavigation::clean_group().
		$in      = isset( $_POST['nav_groups'] ) && is_array( $_POST['nav_groups'] ) ? wp_unslash( $_POST['nav_groups'] ) : array();
		$import  = isset( $_POST['nav_import'] ) ? sanitize_key( wp_unslash( $_POST['nav_import'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$groups  = array();
		$ids     = array();
		$skipped = array();
		foreach ( $in as $gkey => $g ) {
			if ( ! is_array( $g ) || ! empty( $g['remove'] ) || count( $groups ) >= SiteNavigation::MAX_GROUPS ) {
				continue;
			}
			$rows = array();
			foreach ( isset( $g['items'] ) && is_array( $g['items'] ) ? $g['items'] : array() as $row ) {
				if ( is_array( $row ) && empty( $row['remove'] ) ) {
					$rows[] = $row;
				}
			}
			// Keep what the user typed for the message before the address is cleaned.
			$typed = array();
			foreach ( $rows as $row ) {
				$typed[] = isset( $row['label'] ) && '' !== trim( (string) $row['label'] ) ? sanitize_text_field( (string) $row['label'] ) : ( isset( $row['url'] ) ? sanitize_text_field( (string) $row['url'] ) : '' );
			}
			$clean_rows = array_map( array( SiteNavigation::class, 'clean_item' ), $rows );
			$problems   = SiteNavigation::item_problems( $clean_rows );
			$keep       = array();
			foreach ( $clean_rows as $i => $item ) {
				if ( isset( $problems[ $i ] ) ) {
					$name      = '' !== $typed[ $i ] ? $typed[ $i ] : ( 'page' === $item['type'] ? wp_strip_all_tags( get_the_title( $item['id'] ) ) : '' );
					$skipped[] = ( '' !== $name ? '“' . $name . '”: ' : '' ) . $problems[ $i ];
					continue;
				}
				$keep[] = $item;
			}
			$name = isset( $g['name'] ) ? sanitize_text_field( (string) $g['name'] ) : '';
			$id   = isset( $g['id'] ) ? sanitize_key( $g['id'] ) : '';
			if ( '' === $id ) {
				$id = ! $groups ? 'main' : sanitize_title( $name );
			}
			$id   = '' !== $id ? substr( $id, 0, 40 ) : 'group';
			$base = $id;
			$n    = 2;
			while ( isset( $ids[ $id ] ) ) {
				$id = $base . '-' . $n++;
			}
			$ids[ $id ] = true;
			$group      = array( 'id' => $id, 'name' => $name, 'source' => isset( $g['source'] ) && 'menu' === $g['source'] ? 'menu' : 'custom', 'menu' => isset( $g['menu'] ) ? absint( $g['menu'] ) : 0, 'items' => $keep );
			if ( 'menu' === $group['source'] && ( ! $group['menu'] || ! wp_get_nav_menu_object( $group['menu'] ) ) ) {
				$group['source'] = 'custom';
				$group['menu']   = 0;
			}
			if ( '' !== $import && (string) $gkey === $import && 'menu' === $group['source'] ) {
				$group['items']  = self::items_from_menu( $group['menu'] );
				$group['source'] = 'custom';
				$group['menu']   = 0;
			}
			$groups[] = $group;
		}
		// Suggested pages join the first group that is built here.
		$suggest = isset( $_POST['nav_suggest'] ) && is_array( $_POST['nav_suggest'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['nav_suggest'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( $suggest ) {
			$target = -1;
			foreach ( $groups as $gi => $group ) {
				if ( 'custom' === $group['source'] ) {
					$target = $gi;
					break;
				}
			}
			if ( $target < 0 && count( $groups ) < SiteNavigation::MAX_GROUPS ) {
				$groups[] = array( 'id' => isset( $ids['main'] ) ? 'pages' : 'main', 'name' => '', 'source' => 'custom', 'menu' => 0, 'items' => array() );
				$target   = count( $groups ) - 1;
			}
			if ( $target >= 0 ) {
				$have = wp_list_pluck( $groups[ $target ]['items'], 'id' );
				foreach ( $suggest as $pair ) {
					list( $sid, $srole ) = array_pad( explode( ':', $pair ), 2, 'other' );
					$sid = absint( $sid );
					if ( $sid && ! in_array( $sid, $have, true ) && get_post( $sid ) ) {
						$have[]                       = $sid;
						$groups[ $target ]['items'][] = SiteNavigation::clean_item( array( 'type' => 'page', 'id' => $sid, 'role' => $srole ) );
					}
				}
			}
		}
		$clean = array();
		foreach ( $groups as $group ) {
			$c = SiteNavigation::clean_group( $group );
			if ( $c ) {
				$clean[] = $c;
			}
		}
		update_option(
			SiteNavigation::OPTION,
			array(
				'version'     => 2,
				'groups'      => $clean,
				'schema'      => empty( $_POST['nav_schema'] ) ? 0 : 1, // phpcs:ignore WordPress.Security.NonceVerification.Missing
				'breadcrumbs' => empty( $_POST['nav_breadcrumbs'] ) ? 0 : 1, // phpcs:ignore WordPress.Security.NonceVerification.Missing
			),
			false
		);
		if ( $skipped ) {
			/* translators: %s: list of rows that were not saved and why */
			AdminAssets::done( self::SLUG, 'warning', sprintf( __( 'Site navigation saved, but these rows were left out: %s', 'publishrank' ), implode( ' · ', array_slice( $skipped, 0, 8 ) ) ) );
		}
		AdminAssets::done( self::SLUG, 'success', '' !== $import ? __( 'The menu items were copied. You can now rename, reorder and nest them here.', 'publishrank' ) : __( 'Site navigation saved.', 'publishrank' ) );
	}

	/** Copy a WordPress menu into editable items (names, order and nesting are kept). */
	public static function items_from_menu( $menu_id ) {
		$out   = array();
		$depth = array();
		$items = wp_get_nav_menu_items( $menu_id );
		foreach ( is_array( $items ) ? $items : array() as $item ) {
			$parent             = (int) $item->menu_item_parent;
			$d                  = $parent && isset( $depth[ $parent ] ) ? min( SiteNavigation::MAX_DEPTH, $depth[ $parent ] + 1 ) : 0;
			$depth[ $item->ID ] = $d;
			$name               = trim( wp_strip_all_tags( (string) $item->title ) );
			if ( 'post_type' === $item->type && get_post( (int) $item->object_id ) ) {
				$title = trim( wp_strip_all_tags( get_the_title( (int) $item->object_id ) ) );
				$out[] = array( 'type' => 'page', 'id' => (int) $item->object_id, 'label' => $name !== $title ? $name : '', 'depth' => $d );
			} else {
				$out[] = array( 'type' => 'custom', 'url' => (string) $item->url, 'label' => $name, 'depth' => $d );
			}
		}
		return $out;
	}

	public function render() {
		if ( ! \PublishRankSEO\Core\Capabilities::can( 'manage_navigation' ) ) {
			return;
		}
		$s      = SiteNavigation::settings();
		$menus  = SiteNavigation::menu_targets();
		$groups = $s['groups'];
		if ( ! $groups ) {
			$groups[] = array( 'id' => 'main', 'name' => __( 'Site navigation', 'publishrank' ), 'source' => 'custom', 'menu' => 0, 'items' => array() );
		}
		echo '<div class="wrap pr21 prnav">';
		AdminAssets::header( __( 'Site Navigation SEO', 'publishrank' ), __( 'Tell search engines which pages matter most, under the names you choose, and check that each one is easy to reach.', 'publishrank' ) );
		AdminAssets::render_flash();
		HowTo::render(
			'site-navigation',
			__( 'How to use Site Navigation', 'publishrank' ),
			array(
				__( 'Add the pages that matter most, or follow a menu you already built under Appearance → Menus.', 'publishrank' ),
				__( 'Type a name in “Name shown in search data” when it should differ from the page title. Leave it empty to use the page title.', 'publishrank' ),
				__( 'Drag a row by its handle to reorder it. Use the arrow buttons to move it or to place it under the row above.', 'publishrank' ),
				__( 'The preview on the right changes while you type. Press “Save site navigation” to publish it on your homepage.', 'publishrank' ),
			)
		);
		echo '<div class="notice notice-info inline"><p>' . esc_html__( 'No plugin can force Google to show particular pages as sitelinks under your homepage. A clear hierarchy, consistent internal links, breadcrumbs and descriptive names make relevant sitelinks more likely; that is what this screen helps with.', 'publishrank' ) . '</p></div>';
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="prnav-form" novalidate>
			<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
			<?php wp_nonce_field( self::ACTION ); ?>
			<div class="pr21-cols">
			<div class="pr21-main">
			<div id="prnav-groups">
			<?php
			foreach ( $groups as $gi => $group ) {
				$this->render_group( (string) $gi, $group, $menus );
			}
			?>
			</div>
			<p><button type="button" class="button" id="prnav-add-group"><span class="fa-solid fa-plus" aria-hidden="true"></span> <?php esc_html_e( 'Add a navigation group', 'publishrank' ); ?></button> <span class="description"><?php esc_html_e( 'For example a footer or a legal menu.', 'publishrank' ); ?></span></p>
			<section class="pr21-card">
				<h2><span class="fa-solid fa-sliders" aria-hidden="true"></span> <?php esc_html_e( 'Where the names are used', 'publishrank' ); ?></h2>
				<?php
				$suggest = SiteNavigation::suggestions();
				if ( $suggest ) {
					$roles = SiteNavigation::roles();
					echo '<div class="pr21-preview" style="margin:0 0 12px"><span class="pr21-kicker">' . esc_html__( 'Suggested from your page addresses', 'publishrank' ) . '</span>';
					foreach ( $suggest as $sg ) {
						echo '<label class="pr21-check"><input type="checkbox" name="nav_suggest[]" value="' . esc_attr( $sg['id'] . ':' . $sg['role'] ) . '" /> ' . esc_html( $sg['title'] ) . ' <span class="pr21-pill">' . esc_html( $roles[ $sg['role'] ] ) . '</span></label>';
					}
					echo '</div>';
				}
				?>
				<label class="pr21-check"><input type="checkbox" name="nav_schema" id="prnav-schema" value="1" <?php checked( $s['schema'] ); ?> /> <span><?php esc_html_e( 'Describe this navigation on the homepage for search engines', 'publishrank' ); ?><br /><small class="description"><?php esc_html_e( 'Adds a SiteNavigationElement list per group and marks the pages as significant links of the homepage.', 'publishrank' ); ?></small></span></label>
				<label class="pr21-check"><input type="checkbox" name="nav_breadcrumbs" value="1" <?php checked( $s['breadcrumbs'] ); ?> /> <span><?php esc_html_e( 'Use these names in breadcrumbs too', 'publishrank' ); ?><br /><small class="description"><?php esc_html_e( 'A page you renamed here shows the same name in the visible breadcrumb trail and in its BreadcrumbList data.', 'publishrank' ); ?></small></span></label>
				<p id="prnav-errors" class="notice notice-error inline" hidden role="alert"></p>
				<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save site navigation', 'publishrank' ); ?></button></p>
			</section>
			</div>
			<aside class="pr21-side">
				<section class="pr21-card">
					<h2><span class="fa-solid fa-code" aria-hidden="true"></span> <?php esc_html_e( 'Live homepage schema preview', 'publishrank' ); ?></h2>
					<p class="description" id="prnav-preview-note"><?php esc_html_e( 'This is the JSON-LD your homepage will carry after you save.', 'publishrank' ); ?></p>
					<div class="prnav-outline" id="prnav-outline" aria-live="polite"></div>
					<pre class="pr21-code" id="prnav-preview" tabindex="0"><?php
					$built = SiteNavigation::schema_nodes();
					echo esc_html( $s['schema'] && $built['nodes'] ? (string) wp_json_encode( $built['nodes'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) : '' );
					?></pre>
				</section>
				<?php $this->render_breadcrumb_preview( $s ); ?>
				<?php $this->render_orphans(); ?>
			</aside>
			</div>
		</form>
		<template id="prnav-tpl-row-page"><?php $this->render_row( '__G__', '__I__', array( 'type' => 'page', 'id' => 0, 'url' => '', 'label' => '', 'role' => 'other', 'depth' => 0 ), null, array() ); ?></template>
		<template id="prnav-tpl-row-custom"><?php $this->render_row( '__G__', '__I__', array( 'type' => 'custom', 'id' => 0, 'url' => '', 'label' => '', 'role' => 'other', 'depth' => 0 ), null, array() ); ?></template>
		<template id="prnav-tpl-group"><?php $this->render_group( '__G__', array( 'id' => '', 'name' => '', 'source' => 'custom', 'menu' => 0, 'items' => array() ), array() ); ?></template>
		</div>
		<?php
	}

	private function render_group( $g, array $group, array $menus ) {
		$n        = 'nav_groups[' . $g . ']';
		$wp_menus = wp_get_nav_menus();
		$is_menu  = 'menu' === $group['source'];
		echo '<section class="pr21-card prnav-group" data-group="' . esc_attr( $g ) . '">';
		echo '<input type="hidden" name="' . esc_attr( $n ) . '[id]" value="' . esc_attr( $group['id'] ) . '" />';
		echo '<div class="prnav-group__head"><label class="prnav-field prnav-field--grow"><span>' . esc_html__( 'Group name', 'publishrank' ) . '</span><input type="text" class="regular-text" data-nav-group-name name="' . esc_attr( $n ) . '[name]" value="' . esc_attr( $group['name'] ) . '" maxlength="80" placeholder="' . esc_attr__( 'For example: Main navigation', 'publishrank' ) . '" /></label>';
		echo '<label class="prnav-field"><span>' . esc_html__( 'Items come from', 'publishrank' ) . '</span><select data-nav-source name="' . esc_attr( $n ) . '[source]"><option value="custom"' . selected( $is_menu, false, false ) . '>' . esc_html__( 'The list I build here', 'publishrank' ) . '</option><option value="menu"' . selected( $is_menu, true, false ) . ( $wp_menus ? '' : ' disabled' ) . '>' . esc_html__( 'A WordPress menu (stays in sync)', 'publishrank' ) . '</option></select></label>';
		echo '<label class="prnav-field" data-nav-menu-wrap' . ( $is_menu ? '' : ' hidden' ) . '><span>' . esc_html__( 'WordPress menu', 'publishrank' ) . '</span><select data-nav-menu name="' . esc_attr( $n ) . '[menu]"><option value="0">' . esc_html__( '— Select a menu —', 'publishrank' ) . '</option>';
		foreach ( $wp_menus as $menu ) {
			echo '<option value="' . (int) $menu->term_id . '"' . selected( (int) $group['menu'], (int) $menu->term_id, false ) . '>' . esc_html( $menu->name ) . '</option>';
		}
		echo '</select></label>';
		echo '<span class="pr21-pill prnav-count" data-nav-count></span></div>';
		if ( ! $wp_menus ) {
			echo '<p class="description">' . esc_html__( 'You have no WordPress menus yet. Create one under Appearance → Menus to follow it here.', 'publishrank' ) . '</p>';
		}
		// Menu-driven view.
		echo '<div data-nav-menu-view' . ( $is_menu ? '' : ' hidden' ) . '><p class="description">' . esc_html__( 'Names, order and nesting are read from the menu every time the homepage loads. Rename an item under Appearance → Menus (Navigation Label) and the schema follows.', 'publishrank' ) . '</p><ol class="prnav-menu-list" data-nav-menu-list></ol><p><button type="submit" class="button" name="nav_import" value="' . esc_attr( $g ) . '">' . esc_html__( 'Copy this menu here to customise it', 'publishrank' ) . '</button></p></div>';
		// Builder view.
		echo '<div data-nav-custom-view' . ( $is_menu ? ' hidden' : '' ) . '>';
		echo '<div class="prnav-cols-head" aria-hidden="true"><span></span><span>' . esc_html__( 'Name shown in search data', 'publishrank' ) . '</span><span>' . esc_html__( 'Links to', 'publishrank' ) . '</span><span>' . esc_html__( 'Role', 'publishrank' ) . '</span><span>' . esc_html__( 'Move', 'publishrank' ) . '</span></div>';
		echo '<ul class="prnav-list" data-nav-list>';
		$resolved = array();
		foreach ( $group['items'] as $i => $item ) {
			$this->render_row( $g, (string) $i, $item, null, $menus );
		}
		unset( $resolved );
		echo '</ul>';
		echo '<p class="prnav-empty description" data-nav-empty>' . esc_html__( 'No items yet. Add a page or a custom link below.', 'publishrank' ) . '</p>';
		echo '<div class="prnav-add"><div class="prnav-add__box"><strong>' . esc_html__( 'Add a page', 'publishrank' ) . '</strong>';
		wp_dropdown_pages(
			array(
				'name'              => '',
				'id'                => 'prnav-page-' . preg_replace( '/[^A-Za-z0-9_]/', '', (string) $g ),
				'class'             => 'prnav-page-select',
				'show_option_none'  => __( '— Select a page —', 'publishrank' ), // phpcs:ignore WordPress.WP.I18n.MissingArgDomain
				'option_none_value' => '0',
			)
		);
		echo ' <button type="button" class="button" data-nav-add="page">' . esc_html__( 'Add page', 'publishrank' ) . '</button></div>';
		echo '<div class="prnav-add__box"><strong>' . esc_html__( 'Add a custom link', 'publishrank' ) . '</strong><input type="text" data-nav-new-label placeholder="' . esc_attr__( 'Name', 'publishrank' ) . '" aria-label="' . esc_attr__( 'Name of the custom link', 'publishrank' ) . '" /> <input type="url" data-nav-new-url placeholder="https://… ' . esc_attr__( 'or', 'publishrank' ) . ' /path" aria-label="' . esc_attr__( 'Address of the custom link', 'publishrank' ) . '" /> <button type="button" class="button" data-nav-add="custom">' . esc_html__( 'Add link', 'publishrank' ) . '</button></div></div>';
		echo '<p class="prnav-add-error" data-nav-add-error hidden role="alert"></p>';
		echo '</div>';
		echo '<label class="pr21-check prnav-remove-group"><input type="checkbox" name="' . esc_attr( $n ) . '[remove]" value="1" data-nav-remove-group /> ' . esc_html__( 'Delete this group when I save', 'publishrank' ) . '</label>';
		echo '</section>';
	}

	private function render_row( $g, $i, array $item, $unused, array $menus ) {
		$n     = 'nav_groups[' . $g . '][items][' . $i . ']';
		$roles = SiteNavigation::roles();
		$post  = 'page' === $item['type'] && $item['id'] ? get_post( $item['id'] ) : null;
		if ( 'page' === $item['type'] && $item['id'] && ! $post instanceof \WP_Post ) {
			return;
		}
		$title  = $post ? wp_strip_all_tags( get_the_title( $post ) ) : '';
		$url    = $post ? (string) get_permalink( $post ) : $item['url'];
		$reason = $post ? SiteNavigation::post_block_reason( $post ) : '';
		echo '<li class="prnav-row" data-nav-row data-type="' . esc_attr( $item['type'] ) . '" data-depth="' . (int) $item['depth'] . '" data-title="' . esc_attr( $title ) . '" data-url="' . esc_attr( $url ) . '" data-live="' . ( '' === $reason ? '1' : '0' ) . '">';
		echo '<input type="hidden" data-f="type" name="' . esc_attr( $n ) . '[type]" value="' . esc_attr( $item['type'] ) . '" /><input type="hidden" data-f="id" name="' . esc_attr( $n ) . '[id]" value="' . (int) $item['id'] . '" /><input type="hidden" data-f="depth" name="' . esc_attr( $n ) . '[depth]" value="' . (int) $item['depth'] . '" />';
		echo '<span class="prnav-handle" draggable="true" title="' . esc_attr__( 'Drag to reorder', 'publishrank' ) . '" aria-hidden="true"><span class="fa-solid fa-grip-vertical"></span></span>';
		echo '<div class="prnav-cell prnav-cell--label"><label class="screen-reader-text" for="prnav-l-' . esc_attr( $g . '-' . $i ) . '">' . esc_html__( 'Name shown in search data', 'publishrank' ) . '</label><input type="text" id="prnav-l-' . esc_attr( $g . '-' . $i ) . '" data-f="label" name="' . esc_attr( $n ) . '[label]" value="' . esc_attr( $item['label'] ) . '" maxlength="120" placeholder="' . esc_attr( 'page' === $item['type'] ? ( '' !== $title ? $title : __( 'Page title', 'publishrank' ) ) : __( 'Name', 'publishrank' ) ) . '" />';
		if ( 'page' === $item['type'] ) {
			echo '<small class="prnav-hint" data-nav-title-hint>' . ( '' !== $title ? esc_html( sprintf( /* translators: %s: page title */ __( 'Page title: %s', 'publishrank' ), $title ) ) : '' ) . '</small>';
		}
		echo '</div><div class="prnav-cell prnav-cell--target">';
		if ( 'page' === $item['type'] ) {
			echo '<a data-nav-link href="' . esc_url( $url ) . '" target="_blank" rel="noopener"><code>' . esc_html( $post ? wp_make_link_relative( $url ) : '' ) . '</code></a>';
			if ( $post ) {
				$checks = SiteNavigation::audit( $post, $menus );
				$ok     = count( array_filter( $checks, static function ( $c ) { return true === $c['ok']; } ) );
				echo '<details class="prnav-health"><summary><span class="pr21-badge ' . ( '' !== $reason ? 'is-bad' : ( $ok === count( $checks ) ? 'is-good' : 'is-warn' ) ) . '">' . ( '' !== $reason ? esc_html( $reason ) : esc_html( sprintf( /* translators: 1: passed checks, 2: all checks */ __( 'Health %1$d/%2$d', 'publishrank' ), $ok, count( $checks ) ) ) ) . '</span></summary><ul class="pr21-checklist">';
				foreach ( $checks as $c ) {
					$icon = true === $c['ok'] ? 'fa-circle-check is-good' : ( false === $c['ok'] ? 'fa-circle-xmark is-bad' : 'fa-circle-question is-warn' );
					echo '<li><span class="fa-solid ' . esc_attr( $icon ) . '" aria-hidden="true"></span> ' . esc_html( $c['label'] ) . ( '' !== $c['detail'] ? ' <small>(' . esc_html( $c['detail'] ) . ')</small>' : '' ) . '</li>';
				}
				echo '</ul></details>';
			} else {
				echo '<span class="pr21-badge" data-nav-unsaved>' . esc_html__( 'Not saved yet', 'publishrank' ) . '</span>';
			}
		} else {
			echo '<label class="screen-reader-text" for="prnav-u-' . esc_attr( $g . '-' . $i ) . '">' . esc_html__( 'Address', 'publishrank' ) . '</label><input type="url" id="prnav-u-' . esc_attr( $g . '-' . $i ) . '" data-f="url" name="' . esc_attr( $n ) . '[url]" value="' . esc_attr( $item['url'] ) . '" placeholder="https://…" />';
		}
		echo '<small class="prnav-row-error" data-nav-error hidden role="alert"></small></div><div class="prnav-cell prnav-cell--role">';
		if ( 'page' === $item['type'] ) {
			echo '<select data-f="role" name="' . esc_attr( $n ) . '[role]" aria-label="' . esc_attr__( 'Role', 'publishrank' ) . '">';
			foreach ( $roles as $key => $label ) {
				echo '<option value="' . esc_attr( $key ) . '"' . selected( $item['role'], $key, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
		} else {
			echo '<span class="pr21-pill">' . esc_html__( 'Custom link', 'publishrank' ) . '</span>';
		}
		echo '</div><div class="prnav-cell prnav-cell--move">';
		$btn = static function ( $act, $icon, $label ) {
			return '<button type="button" class="button button-small" data-nav-act="' . esc_attr( $act ) . '" aria-label="' . esc_attr( $label ) . '" title="' . esc_attr( $label ) . '"><span class="fa-solid ' . esc_attr( $icon ) . '" aria-hidden="true"></span></button>';
		};
		echo $btn( 'up', 'fa-arrow-up', __( 'Move up', 'publishrank' ) ) . $btn( 'down', 'fa-arrow-down', __( 'Move down', 'publishrank' ) ) . $btn( 'out', 'fa-outdent', __( 'Move out one level', 'publishrank' ) ) . $btn( 'in', 'fa-indent', __( 'Place under the item above', 'publishrank' ) ) . $btn( 'remove', 'fa-trash-can', __( 'Remove', 'publishrank' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
		echo '</div></li>';
	}

	/** Breadcrumb trail each important page will show (WordPress hierarchy, no guessing). */
	private function render_breadcrumb_preview( array $s ) {
		if ( ! $s['pages'] ) {
			return;
		}
		echo '<section class="pr21-card"><h2><span class="fa-solid fa-chevron-right" aria-hidden="true"></span> ' . esc_html__( 'Breadcrumb trails', 'publishrank' ) . '</h2>';
		foreach ( array_slice( $s['pages'], 0, 12 ) as $row ) {
			$post = get_post( $row['id'] );
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}
			$trail = array( (string) get_option( 'publishrank_breadcrumb_home_label', __( 'Home', 'publishrank' ) ) );
			foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor ) {
				$trail[] = get_the_title( $ancestor );
			}
			$labels  = $s['breadcrumbs'] ? SiteNavigation::custom_labels() : array();
			$key     = SiteNavigation::url_key( (string) get_permalink( $post ) );
			$trail[] = isset( $labels[ $key ] ) ? $labels[ $key ] : get_the_title( $post );
			echo '<div class="pr21-trail">';
			foreach ( $trail as $crumb ) {
				echo '<span>' . esc_html( '' !== $crumb ? $crumb : __( 'Home', 'publishrank' ) ) . '</span>';
			}
			echo '</div>';
		}
		echo '<p class="description"><a href="' . esc_url( Branding::page_url( 'publishrank-breadcrumbs' ) ) . '">' . esc_html__( 'Breadcrumb settings', 'publishrank' ) . '</a></p></section>';
	}

	private function render_orphans() {
		echo '<section class="pr21-card"><h2><span class="fa-solid fa-link-slash" aria-hidden="true"></span> ' . esc_html__( 'Orphaned content', 'publishrank' ) . '</h2>';
		$rows = array();
		if ( class_exists( '\\PublishRankSEO\\InternalLinks\\Store' ) && \PublishRankSEO\InternalLinks\Store::enabled() ) {
			$rows = \PublishRankSEO\InternalLinks\Store::orphans( 0, 1, 10 );
		}
		if ( ! $rows ) {
			echo '<p class="description">' . esc_html__( 'No orphaned content found in the content graph, or the graph has not been scanned yet.', 'publishrank' ) . '</p>';
		} else {
			echo '<ul>';
			foreach ( $rows as $node ) {
				echo '<li><a href="' . esc_url( get_edit_post_link( (int) $node->object_id ) ) . '">' . esc_html( (string) $node->title ) . '</a> <span class="pr21-pill">' . esc_html__( '0 internal links', 'publishrank' ) . '</span></li>';
			}
			echo '</ul>';
		}
		echo '<p class="description"><a href="' . esc_url( Branding::page_url( 'publishrank-seo-internal-links' ) ) . '">' . esc_html__( 'Content Graph and link suggestions', 'publishrank' ) . '</a> · <a href="' . esc_url( Branding::page_url( 'publishrank-link-intelligence' ) ) . '">' . esc_html__( 'Broken link audit', 'publishrank' ) . '</a></p></section>';
	}
}

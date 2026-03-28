<?php
/**
 * Plugin Name: Bricks Bulk Font Uploader
 * Plugin URI: https://teraagency.com
 * Description: Drag & drop bulk font upload + Scan & register existing font files for Bricks Builder Custom Fonts.
 * Version: 2.3.0
 * Author: Tera Agency
 * Author URI: https://teraagency.com
 * License: GPL v2 or later
 * Text Domain: bbfu
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'BBFU_VER', '2.3.0' );
define( 'BBFU_URL', plugin_dir_url( __FILE__ ) );

class BBFU {

    private $font_mimes = [
        'woff2' => 'font/woff2',
        'woff'  => 'font/woff',
        'ttf'   => 'font/ttf',
        'otf'   => 'font/otf',
        'eot'   => 'application/vnd.ms-fontobject',
    ];

    public function __construct() {
        add_action( 'wp_ajax_bbfu_upload', [ $this, 'ajax_upload' ] );
        add_action( 'wp_ajax_bbfu_create', [ $this, 'ajax_create' ] );
        add_action( 'wp_ajax_bbfu_scan', [ $this, 'ajax_scan' ] );
        add_action( 'wp_ajax_bbfu_register', [ $this, 'ajax_register' ] );
        add_action( 'wp_ajax_bbfu_debug_meta', [ $this, 'ajax_debug_meta' ] );
        add_action( 'wp_ajax_bbfu_get_attachment_urls', [ $this, 'ajax_get_attachment_urls' ] );
        add_action( 'wp_ajax_bbfu_test_attachment', [ $this, 'ajax_test_attachment' ] );
        add_filter( 'upload_mimes', [ $this, 'allow_mimes' ] );
        add_filter( 'wp_check_filetype_and_ext', [ $this, 'fix_mime' ], 10, 5 );
        add_action( 'admin_enqueue_scripts', [ $this, 'maybe_enqueue' ] );
        add_action( 'admin_footer', [ $this, 'maybe_render' ] );
    }

    private function get_post_type_from_context() {
        global $pagenow, $post, $typenow;
        $pt = '';
        if ( ! empty( $_GET['post_type'] ) )        $pt = sanitize_key( $_GET['post_type'] );
        if ( empty( $pt ) && ! empty( $typenow ) )  $pt = $typenow;
        if ( empty( $pt ) && ! empty( $_GET['post'] ) ) $pt = get_post_type( absint( $_GET['post'] ) );
        if ( empty( $pt ) && ! empty( $post ) && is_object( $post ) ) $pt = get_post_type( $post );
        return $pt;
    }

    private function get_screen_type() {
        global $pagenow;
        if ( ! in_array( $pagenow, [ 'edit.php', 'post.php', 'post-new.php' ], true ) ) return false;
        $pt = $this->get_post_type_from_context();
        if ( empty( $pt ) ) return false;
        $known = [ 'bricks_fonts', 'bricks_custom_font', 'bricks_custom_fonts', 'bricks_font' ];
        if ( ! in_array( $pt, $known, true ) && ! ( stripos( $pt, 'bricks' ) !== false && stripos( $pt, 'font' ) !== false ) ) return false;
        if ( $pagenow === 'edit.php' )     return 'list';
        if ( $pagenow === 'post.php' )     return 'edit';
        if ( $pagenow === 'post-new.php' ) return 'new';
        return false;
    }

    public function allow_mimes( $m ) {
        $m['woff2'] = 'font/woff2'; $m['woff'] = 'font/woff'; $m['ttf'] = 'font/ttf'; $m['otf'] = 'font/otf'; $m['eot'] = 'application/vnd.ms-fontobject';
        return $m;
    }

    public function fix_mime( $data, $file, $filename, $mimes, $real = '' ) {
        $ext = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
        if ( isset( $this->font_mimes[ $ext ] ) ) { $data['ext'] = $ext; $data['type'] = $this->font_mimes[ $ext ]; $data['proper_filename'] = $filename; }
        return $data;
    }

    public function maybe_enqueue() {
        if ( ! $this->get_screen_type() ) return;
        $bust = BBFU_VER . '.' . time();
        wp_enqueue_style( 'bbfu', BBFU_URL . 'assets/admin.css', [], $bust );
        wp_enqueue_script( 'bbfu', BBFU_URL . 'assets/admin.js', [ 'jquery' ], $bust, true );
        wp_localize_script( 'bbfu', 'BBFU', [
            'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'bbfu' ),
            'exts' => array_keys( $this->font_mimes ), 'cpt' => $this->get_post_type_from_context(),
            'mode' => $this->get_screen_type(), 'ver' => BBFU_VER,
            'post_id' => isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0,
        ] );
    }

    public function maybe_render() {
        if ( ! $this->get_screen_type() ) return;
        ?>
        <div id="bbfu-root" style="display:none">
            <a href="#" class="page-title-action" id="bbfu-btn">⬆ Bulk Upload Fonts</a>
            <a href="#" class="page-title-action" id="bbfu-scan-btn" style="margin-left:4px">🔍 Scan & Link Existing</a>

            <!-- BULK UPLOAD PANEL -->
            <div id="bbfu-panel" class="bbfu-panel" style="display:none">
                <div class="bbfu-info"><b>Bulk Font Upload</b> — Drop font files. Auto-mapped by weight from filename.<br>Name files like <code>FontName-Bold.woff2</code></div>
                <div class="bbfu-drop" id="bbfu-drop"><span class="dashicons dashicons-upload"></span><p><b>Drag & Drop font files here</b></p><p class="sub">or click to browse — .woff2 .woff .ttf .otf .eot</p><input type="file" id="bbfu-inp" multiple accept=".woff,.woff2,.ttf,.otf,.eot" style="display:none"></div>
                <div id="bbfu-sec-files" style="display:none"><div class="bbfu-bar"><b>Files <span id="bbfu-cnt" class="bbfu-badge">0</span></b> <button class="button button-small" id="bbfu-clr" style="color:#b32d2e">Clear</button></div><div id="bbfu-flist"></div><p class="bbfu-ctr"><button class="button button-primary" id="bbfu-map-btn">Preview & Map Fonts</button></p></div>
                <div id="bbfu-sec-map" style="display:none"><div class="bbfu-bar"><b>Font Mapping</b> <small style="color:#757575">edit weights / names, then import</small></div><div id="bbfu-map"></div><p class="bbfu-ctr"><button class="button button-primary button-large" id="bbfu-go">Import to Bricks Custom Fonts</button> <button class="button" id="bbfu-bk">← Back</button></p></div>
                <div id="bbfu-sec-prog" style="display:none"><b>Importing...</b><div class="bbfu-pbar"><div class="bbfu-pfill" id="bbfu-pf"></div></div><p id="bbfu-pt" class="bbfu-ctr sub">Preparing...</p><div class="bbfu-log" id="bbfu-log"></div></div>
                <div id="bbfu-sec-done" style="display:none"><p><span class="dashicons dashicons-yes-alt" style="color:#00a32a;font-size:20px;vertical-align:middle"></span> <b>Import Complete!</b></p><div id="bbfu-res"></div><p class="bbfu-ctr"><button class="button button-primary" onclick="location.reload()">Reload Page</button> <button class="button" id="bbfu-more">Upload More</button></p></div>
            </div>

            <!-- SCAN & LINK PANEL -->
            <div id="bbfu-scan-panel" class="bbfu-panel" style="display:none">
                <div class="bbfu-info"><b>Scan & Link Existing Font Files</b> — Finds font files on your server, registers in Media Library, links to Bricks Custom Fonts with correct weight mapping.</div>
                <div id="bbfu-scan-start">
                    <p style="margin:0 0 8px">Subfolder to scan (relative to <code>/wp-content/uploads/</code>):</p>
                    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                        <code style="background:#f0f0f1;padding:4px 8px;border-radius:3px">/wp-content/uploads/</code>
                        <input type="text" id="bbfu-scan-path" placeholder="e.g. 2025/09" style="width:200px;padding:4px 8px" value="">
                        <button class="button button-primary" id="bbfu-scan-go">🔍 Scan Now</button>
                    </div>
                </div>
                <div id="bbfu-scan-loading" style="display:none"><p><span class="spinner is-active" style="float:none;margin:0 6px 0 0;vertical-align:middle"></span> Scanning...</p></div>
                <div id="bbfu-scan-results" style="display:none">
                    <div class="bbfu-bar"><b>Found Font Files <span id="bbfu-scan-cnt" class="bbfu-badge">0</span></b> <small id="bbfu-scan-reg-info" style="color:#646970"></small></div>
                    <div id="bbfu-scan-list" style="max-height:250px;overflow-y:auto;margin-bottom:10px"></div>
                    <div class="bbfu-bar" style="margin-top:12px"><b>Font Mapping Preview</b> <small style="color:#757575">edit weights / names before linking</small></div>
                    <div id="bbfu-scan-map"></div>
                    <p class="bbfu-ctr" style="margin-top:12px">
                        <button class="button button-primary button-large" id="bbfu-register-go">✓ Register in Media Library & Link to Bricks</button>
                        <button class="button" id="bbfu-scan-back">← Back</button>
                    </p>
                </div>
                <div id="bbfu-scan-prog" style="display:none"><b>Registering & Linking...</b><div class="bbfu-pbar"><div class="bbfu-pfill" id="bbfu-scan-pf"></div></div><p id="bbfu-scan-pt" class="bbfu-ctr sub">Preparing...</p><div class="bbfu-log" id="bbfu-scan-log"></div></div>
                <div id="bbfu-scan-done" style="display:none"><p><span class="dashicons dashicons-yes-alt" style="color:#00a32a;font-size:20px;vertical-align:middle"></span> <b>Done!</b></p><div id="bbfu-scan-res"></div><p class="bbfu-ctr"><button class="button button-primary" onclick="location.reload()">Reload Page</button> <button class="button" id="bbfu-debug-meta">🔍 Debug Meta</button> <button class="button" id="bbfu-test-att">🧪 Test Attachment</button></p><div id="bbfu-debug-output" style="display:none;margin-top:10px"></div></div>
            </div>
        </div>
        <?php
    }

    // ========== AJAX: Upload single file ==========
    public function ajax_upload() {
        check_ajax_referer( 'bbfu', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'No access' );
        if ( empty( $_FILES['file'] ) ) wp_send_json_error( 'No file' );
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $up = wp_handle_upload( $_FILES['file'], [ 'test_form' => false, 'mimes' => $this->font_mimes ] );
        if ( isset( $up['error'] ) ) wp_send_json_error( $up['error'] );
        $id = wp_insert_attachment( [ 'post_mime_type' => $up['type'], 'post_title' => sanitize_file_name( $_FILES['file']['name'] ), 'post_status' => 'inherit' ], $up['file'] );
        if ( is_wp_error( $id ) ) wp_send_json_error( $id->get_error_message() );
        wp_send_json_success( [ 'id' => $id, 'url' => $up['url'] ] );
    }

    // ========== AJAX: Create Bricks font posts (drag & drop) ==========
    public function ajax_create() {
        check_ajax_referer( 'bbfu', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'No access' );
        $data = json_decode( stripslashes( $_POST['fonts'] ?? '' ), true );
        if ( ! is_array( $data ) || empty( $data ) ) wp_send_json_error( 'No data' );
        $cpt = sanitize_key( $_POST['cpt'] ?? 'bricks_fonts' );
        $upload = wp_upload_dir();
        $ok = []; $err = [];
        foreach ( $data as $family => $variants ) {
            $family = sanitize_text_field( $family );
            $existing = get_posts( [ 'post_type' => $cpt, 'title' => $family, 'post_status' => 'any', 'numberposts' => 1 ] );
            $is_new = empty( $existing );
            if ( ! $is_new ) { $pid = $existing[0]->ID; $ev = []; }
            else { $pid = wp_insert_post( [ 'post_title' => $family, 'post_type' => $cpt, 'post_status' => 'publish' ] ); if ( is_wp_error( $pid ) ) { $err[] = $family . ': ' . $pid->get_error_message(); continue; } $ev = []; }

            $font_faces = [];
            foreach ( $variants as $v ) {
                $weight = sanitize_text_field( $v['weight'] ?? '400' );
                $vd = [ 'font-weight' => $weight, 'font-style' => sanitize_text_field( $v['style'] ?? 'normal' ) ];
                $face = [];
                foreach ( [ 'woff2', 'woff', 'ttf', 'otf', 'eot' ] as $fmt ) {
                    if ( ! empty( $v['files'][ $fmt ]['url'] ) ) {
                        $vd[ $fmt ] = esc_url_raw( $v['files'][ $fmt ]['url'] );
                        // Look up attachment ID from URL
                        $att_id = attachment_url_to_postid( $v['files'][ $fmt ]['url'] );
                        if ( ! $att_id ) {
                            // Try by guid
                            global $wpdb;
                            $att_id = (int) $wpdb->get_var( $wpdb->prepare(
                                "SELECT ID FROM {$wpdb->posts} WHERE guid = %s LIMIT 1",
                                $v['files'][ $fmt ]['url']
                            ) );
                        }
                        if ( $att_id ) $face[ $fmt ] = $att_id;
                    }
                }
                $ev[] = $vd;
                if ( ! empty( $face ) ) $font_faces[ (int) $weight ] = $face;
            }
            update_post_meta( $pid, 'bricks_custom_font_variants', $ev );
            if ( ! empty( $font_faces ) ) {
                update_post_meta( $pid, 'bricks_font_faces', $font_faces );
            }
            $ok[] = [ 'family' => $family, 'n' => count( $variants ), 'new' => $is_new ];
        }
        wp_send_json_success( [ 'ok' => $ok, 'err' => $err ] );
    }

    // ========== AJAX: Scan ==========
    public function ajax_scan() {
        check_ajax_referer( 'bbfu', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'No access' );

        $subpath  = sanitize_text_field( $_POST['path'] ?? '' );
        $upload   = wp_upload_dir();
        $base_dir = trailingslashit( $upload['basedir'] );
        $base_url = trailingslashit( $upload['baseurl'] );

        $scan_dir = $base_dir;
        if ( ! empty( $subpath ) ) {
            $subpath  = str_replace( '..', '', $subpath );
            $subpath  = ltrim( $subpath, '/' );
            $scan_dir = $base_dir . $subpath;
        }

        if ( ! is_dir( $scan_dir ) ) wp_send_json_error( 'Directory not found: /wp-content/uploads/' . $subpath );

        $font_exts = array_keys( $this->font_mimes );
        $found     = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator( $scan_dir, RecursiveDirectoryIterator::SKIP_DOTS ),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ( $iterator as $file ) {
            if ( ! $file->isFile() ) continue;
            $ext = strtolower( $file->getExtension() );
            if ( ! in_array( $ext, $font_exts, true ) ) continue;

            $filepath = $file->getPathname();
            $relative = str_replace( $base_dir, '', $filepath );
            $url      = $base_url . str_replace( DIRECTORY_SEPARATOR, '/', $relative );
            $att_id   = $this->get_attachment_by_file( $filepath );

            $found[] = [
                'filename'      => $file->getFilename(),
                'filepath'      => $filepath,
                'relative'      => $relative,
                'url'           => $url,
                'ext'           => $ext,
                'size'          => $file->getSize(),
                'registered'    => $att_id > 0,
                'attachment_id' => $att_id,
            ];
        }

        usort( $found, function( $a, $b ) { return strcasecmp( $a['filename'], $b['filename'] ); } );
        wp_send_json_success( [ 'files' => $found, 'base_url' => $base_url ] );
    }

    private function get_attachment_by_file( $filepath ) {
        global $wpdb;
        $upload   = wp_upload_dir();
        $base_dir = trailingslashit( $upload['basedir'] );
        $relative = str_replace( $base_dir, '', $filepath );

        $id = $wpdb->get_var( $wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND guid LIKE %s LIMIT 1",
            '%' . $wpdb->esc_like( basename( $filepath ) )
        ) );
        if ( $id ) return (int) $id;

        $id = $wpdb->get_var( $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s LIMIT 1",
            $relative
        ) );
        return $id ? (int) $id : 0;
    }

    // ========== AJAX: Register & Link ==========
    public function ajax_register() {
        check_ajax_referer( 'bbfu', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'No access' );

        $data = json_decode( stripslashes( $_POST['fonts'] ?? '' ), true );
        if ( ! is_array( $data ) || empty( $data ) ) wp_send_json_error( 'No font data received' );

        $cpt     = sanitize_key( $_POST['cpt'] ?? 'bricks_fonts' );
        $upload  = wp_upload_dir();
        $basedir = trailingslashit( $upload['basedir'] );
        $baseurl = trailingslashit( $upload['baseurl'] );

        $ok = []; $err = []; $registered_count = 0;
        $debug = [];

        foreach ( $data as $family => $variants ) {
            $family = sanitize_text_field( $family );
            if ( empty( $family ) || ! is_array( $variants ) ) continue;

            // Find or create font post
            $existing = get_posts( [
                'post_type'   => $cpt,
                'title'       => $family,
                'post_status' => 'any',
                'numberposts' => 1,
            ] );

            $is_new = empty( $existing );

            if ( ! $is_new ) {
                $pid = $existing[0]->ID;
            } else {
                $pid = wp_insert_post( [
                    'post_title'  => $family,
                    'post_type'   => $cpt,
                    'post_status' => 'publish',
                ] );
                if ( is_wp_error( $pid ) ) {
                    $err[] = $family . ': ' . $pid->get_error_message();
                    continue;
                }
            }

            // Build both meta structures
            $bricks_variants  = [];
            $bricks_font_faces = [];

            foreach ( $variants as $v ) {
                if ( ! is_array( $v ) ) continue;

                $weight = sanitize_text_field( $v['weight'] ?? '400' );
                $style  = sanitize_text_field( $v['style'] ?? 'normal' );
                $w_int  = (int) $weight;

                $variant_data = [
                    'font-weight' => $weight,
                    'font-style'  => $style,
                ];

                $face_entry = [];
                $files_info = $v['files'] ?? [];

                foreach ( [ 'woff2', 'woff', 'ttf', 'otf', 'eot' ] as $fmt ) {
                    if ( empty( $files_info[ $fmt ] ) ) continue;
                    $fi = $files_info[ $fmt ];
                    if ( ! is_array( $fi ) ) continue;

                    $filepath = $fi['filepath'] ?? '';
                    $url      = $fi['url'] ?? '';

                    if ( empty( $filepath ) || ! file_exists( $filepath ) ) continue;

                    $relative = str_replace( $basedir, '', $filepath );
                    $ext      = strtolower( pathinfo( $filepath, PATHINFO_EXTENSION ) );
                    $mime     = $this->font_mimes[ $ext ] ?? 'application/octet-stream';

                    // Ensure URL is correct
                    if ( empty( $url ) ) {
                        $url = $baseurl . str_replace( DIRECTORY_SEPARATOR, '/', $relative );
                    }

                    // Register as attachment
                    $att_id = $this->ensure_attachment( $filepath, $relative, $url, $mime );
                    if ( $att_id ) {
                        $face_entry[ $fmt ] = (int) $att_id;
                        $registered_count++;
                        // Verify immediately
                        $verify_url = wp_get_attachment_url( $att_id );
                        $verify_file = get_post_meta( $att_id, '_wp_attached_file', true );
                        $debug[] = "OK: {$fmt} att#{$att_id} file={$verify_file} url=" . ($verify_url ?: 'EMPTY');
                    } else {
                        $debug[] = "FAIL: {$fmt} for {$relative}";
                    }

                    $variant_data[ $fmt ] = esc_url_raw( $url );
                }

                $bricks_variants[] = $variant_data;
                if ( ! empty( $face_entry ) ) {
                    $bricks_font_faces[ $w_int ] = $face_entry;
                }
            }

            // Save both meta keys
            update_post_meta( $pid, 'bricks_custom_font_variants', $bricks_variants );
            update_post_meta( $pid, 'bricks_font_faces', $bricks_font_faces );

            // Verify
            $saved_v = get_post_meta( $pid, 'bricks_custom_font_variants', true );
            $saved_f = get_post_meta( $pid, 'bricks_font_faces', true );

            $ok[] = [
                'family'      => $family,
                'n'           => count( $bricks_variants ),
                'new'         => $is_new,
                'pid'         => $pid,
                'saved_count' => is_array( $saved_v ) ? count( $saved_v ) : 0,
            ];

            $debug[] = [
                'family'      => $family,
                'pid'         => $pid,
                'variants'    => count( $bricks_variants ),
                'faces'       => is_array( $saved_f ) ? $saved_f : 'NOT_ARRAY',
                'first_var'   => ! empty( $bricks_variants[0] ) ? $bricks_variants[0] : null,
            ];
        }

        wp_send_json_success( [
            'ok'         => $ok,
            'err'        => $err,
            'registered' => $registered_count,
            'debug'      => $debug,
        ] );
    }

    /**
     * Ensure a file has a proper WordPress attachment record.
     * Creates fresh if needed, always ensures correct data.
     */
    private function ensure_attachment( $filepath, $relative, $url, $mime ) {
        global $wpdb;

        $att_id = 0;
        $method = 'none';

        // 1. Try to find by exact _wp_attached_file with correct relative path
        $att_id = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s LIMIT 1",
            $relative
        ) );
        if ( $att_id ) {
            // Verify this post actually exists and is an attachment
            $post_type = get_post_type( $att_id );
            if ( $post_type !== 'attachment' ) $att_id = 0;
            else $method = 'wp_attached_file';
        }

        // 2. If not found, CREATE a new attachment (don't search by guid — old records are unreliable)
        if ( ! $att_id ) {
            $att_id = wp_insert_attachment( [
                'post_mime_type' => $mime,
                'post_title'     => sanitize_file_name( basename( $filepath ) ),
                'post_status'    => 'inherit',
                'guid'           => $url,
            ], false, 0 );

            if ( is_wp_error( $att_id ) ) {
                error_log( '[BBFU] wp_insert_attachment FAILED: ' . $att_id->get_error_message() );
                $att_id = 0;
            } else {
                $method = 'wp_insert_new';
            }
        }

        // ALWAYS update to ensure correct data
        if ( $att_id ) {
            $wpdb->update( $wpdb->posts, [
                'post_mime_type' => $mime,
                'guid'           => $url,
            ], [ 'ID' => $att_id ] );

            update_post_meta( $att_id, '_wp_attached_file', $relative );
            clean_attachment_cache( $att_id );
        }

        error_log( "[BBFU] ensure_attachment: file={$relative} att_id={$att_id} method={$method}" );
        return $att_id;
    }

    // ========== AJAX: Test single attachment creation ==========
    public function ajax_test_attachment() {
        check_ajax_referer( 'bbfu', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'No access' );

        $upload  = wp_upload_dir();
        $basedir = trailingslashit( $upload['basedir'] );
        $baseurl = trailingslashit( $upload['baseurl'] );

        $test_file = sanitize_text_field( $_POST['file'] ?? '' );
        if ( empty( $test_file ) ) wp_send_json_error( 'No file specified' );

        $filepath = $basedir . $test_file;
        $exists   = file_exists( $filepath );
        $relative = $test_file;
        $url      = $baseurl . $test_file;
        $ext      = strtolower( pathinfo( $filepath, PATHINFO_EXTENSION ) );
        $mime     = $this->font_mimes[ $ext ] ?? 'application/octet-stream';

        $results = [
            'filepath'   => $filepath,
            'exists'     => $exists,
            'relative'   => $relative,
            'url'        => $url,
            'mime'       => $mime,
        ];

        if ( ! $exists ) {
            wp_send_json_error( array_merge( $results, [ 'error' => 'File not found on disk' ] ) );
        }

        // Test wp_insert_attachment
        $att1 = wp_insert_attachment( [
            'post_mime_type' => $mime,
            'post_title'     => 'BBFU_TEST_' . basename( $filepath ),
            'post_status'    => 'inherit',
            'guid'           => $url . '?test=' . time(),
        ], false, 0 );

        $results['wp_insert_result'] = is_wp_error( $att1 ) ? $att1->get_error_message() : $att1;

        if ( ! is_wp_error( $att1 ) && $att1 ) {
            update_post_meta( $att1, '_wp_attached_file', $relative );
            $results['wp_get_attachment_url'] = wp_get_attachment_url( $att1 );

            // Clean up test
            wp_delete_attachment( $att1, true );
            $results['test_cleaned'] = true;
        }

        // Test direct DB
        global $wpdb;
        $db_result = $wpdb->insert( $wpdb->posts, [
            'post_author'           => get_current_user_id(),
            'post_date'             => current_time( 'mysql' ),
            'post_date_gmt'         => current_time( 'mysql', 1 ),
            'post_title'            => 'BBFU_DBTEST_' . basename( $filepath ),
            'post_status'           => 'inherit',
            'post_type'             => 'attachment',
            'post_mime_type'        => $mime,
            'guid'                  => $url . '?dbtest=' . time(),
            'post_modified'         => current_time( 'mysql' ),
            'post_modified_gmt'     => current_time( 'mysql', 1 ),
            'post_name'             => 'bbfu-dbtest-' . time(),
            'post_content'          => '',
            'post_excerpt'          => '',
            'to_ping'               => '',
            'pinged'                => '',
            'post_content_filtered' => '',
        ] );

        $results['db_insert_result'] = $db_result ? $wpdb->insert_id : 'FAILED: ' . $wpdb->last_error;

        if ( $db_result ) {
            $db_att_id = $wpdb->insert_id;
            update_post_meta( $db_att_id, '_wp_attached_file', $relative );
            $results['db_wp_get_url'] = wp_get_attachment_url( $db_att_id );

            // Build manually
            $results['db_manual_url'] = $baseurl . get_post_meta( $db_att_id, '_wp_attached_file', true );

            // Clean up
            wp_delete_attachment( $db_att_id, true );
        }

        // Check what existing attachments exist for this filename
        $existing = $wpdb->get_results( $wpdb->prepare(
            "SELECT p.ID, p.guid, p.post_mime_type, pm.meta_value as attached_file
             FROM {$wpdb->posts} p
             LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_wp_attached_file'
             WHERE p.post_type = 'attachment' AND p.guid LIKE %s
             ORDER BY p.ID DESC LIMIT 10",
            '%' . $wpdb->esc_like( basename( $filepath ) ) . '%'
        ) );

        $results['existing_attachments'] = $existing;

        wp_send_json_success( $results );
    }
    // ========== AJAX: Get attachment URLs in batch ==========
    public function ajax_get_attachment_urls() {
        check_ajax_referer( 'bbfu', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'No access' );

        $ids_str = sanitize_text_field( $_POST['ids'] ?? '' );
        if ( empty( $ids_str ) ) wp_send_json_error( 'No IDs' );

        $ids  = array_map( 'absint', explode( ',', $ids_str ) );
        $urls = [];
        $upload = wp_upload_dir();

        foreach ( $ids as $att_id ) {
            if ( ! $att_id ) continue;

            $url = '';

            // Method 1: Build from _wp_attached_file (most reliable for fonts)
            $relative = get_post_meta( $att_id, '_wp_attached_file', true );
            if ( $relative && strpos( $relative, '/' ) !== false ) {
                // Looks like a relative path, build URL
                $url = trailingslashit( $upload['baseurl'] ) . $relative;
            }

            // Method 2: Try standard WordPress way
            if ( ! $url ) {
                $url = wp_get_attachment_url( $att_id );
            }

            // Method 3: Use guid
            if ( ! $url ) {
                $post = get_post( $att_id );
                if ( $post && $post->guid ) $url = $post->guid;
            }

            if ( $url ) $urls[ $att_id ] = $url;
        }

        wp_send_json_success( [ 'urls' => $urls ] );
    }

    // ========== AJAX: Debug - read back saved meta ==========
    public function ajax_debug_meta() {
        check_ajax_referer( 'bbfu', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'No access' );

        $post_id = absint( $_POST['post_id'] ?? 0 );
        if ( ! $post_id ) wp_send_json_error( 'No post_id' );

        $variants = get_post_meta( $post_id, 'bricks_custom_font_variants', true );

        // Also get ALL meta keys for this post that contain "font" or "bricks"
        $all_meta = get_post_meta( $post_id );
        $font_meta = [];
        foreach ( $all_meta as $key => $values ) {
            if ( stripos( $key, 'font' ) !== false || stripos( $key, 'bricks' ) !== false ) {
                $font_meta[ $key ] = $values;
            }
        }

        wp_send_json_success( [
            'post_id'    => $post_id,
            'post_title' => get_the_title( $post_id ),
            'post_type'  => get_post_type( $post_id ),
            'variants'   => $variants,
            'font_meta'  => $font_meta,
            'meta_keys'  => array_keys( $all_meta ),
        ] );
    }
}

new BBFU();

<?php
/**
 * minimalizr functions and definitions
 *
 * @package minimalizr
 */
 

if ( !defined( 'WPINC' ) ) exit;

define('MINIMALIZR_VERSION', '1.5.45');


#[AllowDynamicProperties]
class Minimalizr {

	private readonly string $theme_directory;
	private readonly int|string $version;

	public function __construct()
	{
		$this->theme_directory = get_template_directory();
		$this->load_dependencies();

		$this->version = is_local_host() ? time() : MINIMALIZR_VERSION;
		
		add_action('after_setup_theme', [$this, 'after_setup_theme']);
		add_filter('upload_mimes', [$this, 'add_svg_support']);
		add_filter('post_class', [$this, 'remove_hentry']);

		// meta tags
		add_filter('language_attributes', [$this, 'doctype_opengraph']);
		add_action('wp_head', [$this, 'meta_tags']);

		// page defaults
		add_filter( 'pre_get_document_title', [$this, 'wp_title'], 100);
		add_filter('the_content', [$this, 'modify_content']);
		add_filter('the_title', [$this, 'modify_the_title']);
		add_filter('get_the_excerpt', [$this, 'modify_get_the_excerpt']);

		// scripts
		add_filter('minimal_ld_json', [$this, 'ld_json_cb'], 1);
		add_action('wp_head', [$this, 'ld_json_script']);
		add_action('wp_enqueue_scripts', [$this, 'minimalizr_styles'], 0);
		add_action('wp_enqueue_scripts', [$this, 'minimalizr_scripts'], 0);
		add_action('enqueue_block_editor_assets', [$this, 'minimalizr_editor_styles'], 0);

		// shortcodes
		add_shortcode('obfuscate', [$this, 'hide_string']);
		add_shortcode('translate_string', [$this, 'translate_string']);

		// widgets
		add_filter('widget_text', 'do_shortcode');
		add_action('widgets_init', [$this, 'widgets_init'], 100);

		// remover defaults
		remove_action('wp_head', 'feed_links', 2);
		remove_action('wp_head', 'feed_links_extra', 3);
		remove_action('wp_head', 'rest_output_link_wp_head');
		remove_action('wp_head', 'wp_oembed_add_discovery_links');
		remove_action('template_redirect', 'rest_output_link_header', 11);
		remove_action('wp_head', 'rsd_link');
		remove_action('wp_head', 'wlwmanifest_link');
		remove_action('wp_head', 'wp_shortlink_wp_head');
		remove_action('wp_head', 'wp_generator');
		remove_action('wp_head', 'print_emoji_detection_script', 7);
		remove_action('wp_print_styles', 'print_emoji_styles');
		remove_action('admin_print_scripts', 'print_emoji_detection_script');
		remove_action('admin_print_styles', 'print_emoji_styles');
		add_filter('xmlrpc_enabled', '__return_false');

		// tamaños de medios personalizados
		add_action('after_switch_theme', [$this, 'after_switch_theme']);
		add_filter('intermediate_image_sizes_advanced', [$this, 'restrict_image_sizes'], 999);
		add_filter('big_image_size_threshold', '__return_false');
	}

	public function load_dependencies() : void
	{

		if(!defined('DY_CORE_VERSION'))
		{
			require_once $this->theme_directory . '/submodules/dy-core/loader.php';
		}


		require_once $this->theme_directory . '/inc/minimal-params.php';
		Minimalizr_Params::register();

		require $this->theme_directory . '/inc/template-tags.php';

		require $this->theme_directory . '/inc/extras.php';

		require $this->theme_directory . '/inc/customizer.php';

		require $this->theme_directory . '/inc/bootstrap-nav-walker.php';

		require $this->theme_directory . '/inc/metaboxes.php';

		require $this->theme_directory . '/inc/minimal.php';

		require_once $this->theme_directory . '/inc/minimal-class.php';

		require_once $this->theme_directory . '/inc/minimal-alert.php';
	}


	function get_inline_css(string $sheet) : string {
		ob_start();
		require_once($this->theme_directory . '/css/'.$sheet.'.css');
		$output = ob_get_contents();
		ob_end_clean();
		return (string) $output;	
	}
	
	
	public function translate_string(array|string $attr): string
	{
		if ( ! is_array( $attr ) ) {
			return '';
		}

		$output = '';
		$languages = get_languages();
		$current_language = current_language();
		$text = '';
		$tag = 'div';
		$class_attr = '';
	
		for($x = 0; $x < count($languages); $x++)
		{
			$lang = $languages[$x];
	
			if($current_language === $lang)
			{
				if(array_key_exists($lang, $attr))
				{
					if(is_string($attr[$lang]) && !empty($attr[$lang]))
					{
						$text = $attr[$lang];
					}
				}
	
				if(array_key_exists('tag', $attr))
				{
					if ( is_string( $attr['tag'] ) && in_array( strtolower( $attr['tag'] ), [ 'div', 'span', 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'em', 'b', 'i', 'small', 'label' ], true ) )
					{
						$tag = strtolower( $attr['tag'] );
					}
				}
				
				if(array_key_exists('class', $attr))
				{
					if(is_string($attr['class']) && !empty($attr['class']))
					{
						$class_attr = ' class="'.esc_attr($attr['class']).'" '; 
					}
				}
			}
		}
	
		if(!empty($text))
		{
			$output = '<'.esc_attr($tag).' '.$class_attr.'>'.esc_html($text).'</'.esc_attr($tag).'>';
		}
	
		return $output;
	}

	public function wp_title(string|null $title) : string|null {
		if(is_singular('post') || is_page())
		{
			$value = '';
			$the_id = get_the_ID();
			$languages = get_languages();
			$current_language = current_language();
			
			for($x = 0; $x < count($languages); $x++)
			{
				$lang = $languages[$x];

				if($lang === $current_language)
				{
					$value = get_post_meta($the_id, 'minimal_title_mod_'.$lang, true);
				}
			}
			
			if(!empty($value))
			{
				$title = $value . ' | '. get_bloginfo( 'name' );
			}
		}
		
		return $title;
	}

	function modify_content(null|string $content) : null|string
	{
		if(is_category() || is_tag())
		{
			$content = get_the_archive_description();
		}
		return $content;
	}

	function modify_the_title(string|null $title) : string|null
	{
		if(is_tax() && in_the_loop())
		{
			$title = get_the_archive_title();
		}
		return $title;
	}

	function modify_get_the_excerpt(string|null $excerpt) : string|null {

		if(is_single() && is_main_query()) {

			global $post;

			if(empty($post->post_excerpt)) {
				 $excerpt = '';
			}
		}
		

		return $excerpt;
	}


	function hide_string(array|string $arr = []) : string {
		
		if (!is_array($arr) || $arr === []) {
			return '';
		}

		if(array_key_exists('email', $arr))
		{
			$email = dy_sanitize_email((string) $arr['email']);

			if (!is_email($email)) {
				return '';
			}

			// Keep ? and # in the recipient, and keep the alphabet sorted like the JS decoder.
			$address = str_replace('%40', '@', rawurlencode($email));
			$alphabet = '%-.0123456789@ABCDEFGHIJKLMNOPQRSTUVWXYZ_abcdefghijklmnopqrstuvwxyz~';
			$key = str_shuffle($alphabet);
			$encoded = strtr($address, $alphabet, $key);
			$id = 'e' . rand(1, 999999999);

			return <<<HTML
				<span id="{$id}">[javascript protected email address]</span><script>
				(() => {
					const key = "{$key}";
					const alphabet = [...key].sort();
					const address = Array.from("{$encoded}", char => alphabet[key.indexOf(char)]).join("");
					const link = document.createElement("a");
					link.href = "mailto:" + address;
					link.textContent = decodeURIComponent(address);
					document.getElementById("{$id}").replaceChildren(link);
				})();
				</script>
				HTML;
		}

		if(array_key_exists('text', $arr) && array_key_exists('url', $arr))
		{
			$link = base64_encode('<a href="'.esc_url($arr['url']).'" target="_blank">'.esc_html($arr['text']).'</a>');
			$script = '<script>document.write(atob("'.$link.'"));</script>';
			return $script;
		}

		return '';
	}

	function ld_json_cb(array $json = []) : array {
		$home_url = home_url();
		$contactPoint = [
			'@type' => 'ContactPoint',
			'contactType' => 'customer service',
		];
		$contact_url = get_the_permalink();
		if ($contact_url) {
			$contactPoint['url'] = $contact_url;
		}
		$social_urls = [];
		$media = ["facebook", "twitter", "linkedin", "youtube", "instagram", "pinterest", "google", "tiktok"];
		
		foreach ($media as $media_id)
		{
			$theme_val = get_theme_mod($media_id, '');

			if (false !== filter_var($theme_val, FILTER_VALIDATE_URL))
			{
				$social_urls[] = $theme_val;
			}
		}

		$organization = [
			'@context' => 'https://schema.org',
			'@type' => 'Organization',
			'url' => $home_url,
			'name' => get_bloginfo('name'),
			'@id' => $home_url . '#org',
		];

		$site_icon = get_site_icon_url();

		if(!empty($site_icon))
		{
			$organization['logo'] = $site_icon;
		}		
		
		if (!empty($social_urls)) {
			$organization['sameAs'] = $social_urls;
		}
		$organization['contactPoint'] = $contactPoint;
		$json['organization'] = $organization;
		
		if(is_singular('post'))
		{
			// --- begin modified block ---

			$post_id = get_queried_object_id();
			$curr_url = get_permalink();

			$mainEntityOfPage = [
				'@type' => 'WebPage',
				'@id' => $curr_url . '#webpage',
				'url' => $curr_url,
			];
			
			$author_name = get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $post_id ) );
			$author = [
				'@type' => 'Person',
				'name' => $author_name ?: ''
			];
			
			$publisher = [
				'@type' => 'Organization',
				'name' => get_bloginfo('name'),
				'@id' => $home_url . '#org',
			];
			
			if(!empty($site_icon))
			{
				$publisher['logo'] = [
					'@type' => 'ImageObject',
					'url' => $site_icon
				];
			}
			
				$image = [];
				$thumbnail_id = get_post_thumbnail_id($post_id);
				$image_data = $thumbnail_id ? wp_get_attachment_image_src($thumbnail_id, 'full') : false;
				if ($image_data)
				{
					$image = [
						'@type' => 'ImageObject',
						'url' => get_the_post_thumbnail_url($post_id, 'full'),
					'width' => $image_data[1],
					'height' => $image_data[2],
				];	
			}

			// Extra helpful fields for an Article
			$post_lang = get_locale();
			$post_content = wp_strip_all_tags( get_post_field('post_content', $post_id) );
			$post_wordcount = str_word_count( $post_content );

			// Category -> articleSection (first category name if available)
			$cats = get_the_category($post_id);
			$article_section = (!empty($cats) && isset($cats[0]->name)) ? $cats[0]->name : '';

			// Tags -> keywords (comma-separated)
			$tags = wp_get_post_tags($post_id, ['fields' => 'names']);
			$keywords = !empty($tags) ? implode(', ', $tags) : '';

			$article = [
 				'@context' => 'https://schema.org',
				'@type'  => 'BlogPosting',
				'headline' => get_the_title(),
				'url'    => get_the_permalink(),
				'datePublished' => get_the_date('c'),
				'dateModified' => get_the_modified_date('c'),
				'mainEntityOfPage' => $mainEntityOfPage,
				'author' => $author,
				'inLanguage' => $post_lang ?: null,
				'articleBody' => mb_substr( $post_content, 0, 5000 ), // keep payload sane
				'wordCount' => $post_wordcount
			];


			$article['description'] = get_post_field( 'post_excerpt', $post_id );


			if($article_section){
				$article['articleSection'] = $article_section;
			}
			if($keywords){
				$article['keywords'] = $keywords;
			}
			
			$article['publisher'] = $publisher;
			
				if (!empty($image))	
				{
				$article['image'] = $image;
			}

			$json['article'] = $article;

			// --- end modified block ---
		}

		return $json;
	}



	public function ld_json_script(): void {
		$ld = apply_filters('minimal_ld_json', []);

		if (empty($ld) || !is_array($ld)) {
			return;
		}

		$scripts = [];

		foreach ($ld as $key => $entry) {
			if (!is_array($entry)) {
				continue;
			}
			$json = wp_json_encode( $entry, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			if ( false === $json ) {
				continue;
			}
			$scripts[] = sprintf(
				'<script type="application/ld+json" id="json_ld_%s">%s</script>',
				esc_attr( (string) $key ),
				$json
			);
		}

		if (!empty($scripts)) {
			echo implode("\n", $scripts);
		}
	}





	function doctype_opengraph(string $output) : string {
		$output = $output ."\r\n\t".'prefix="og: https://ogp.me/ns# fb: https://ogp.me/ns/fb#"';
		return $output;
	}
	
	
	function meta_tags() : void {
	
		global $wp;
		global $post;
		$title = '';
		$description = null;	
		$url =  get_permalink();
		
		
		if(isset($post))
		{
			$title = $post->post_title;
			
			if(has_excerpt())
			{
				$description = (strlen($post->post_excerpt) < 50) ? $title.'. '.$post->post_excerpt : $post->post_excerpt;
			}
			
			$description = apply_filters('minimal_description', $description);
		}
		if(is_tax())
		{
			$tax = get_taxonomy( get_queried_object()->taxonomy );
			$title = $tax->labels->singular_name.': '. single_term_title( '', false );
			$url = home_url(add_query_arg([] ,$wp->request));
			
			$Parsedown = new Parsedown();
			$description = get_term(get_queried_object()->term_id)->description;
			$description = strip_shortcodes($description);
			$description = $Parsedown->line($description);
			$description = strip_tags($description);
		}
		
		$description = $this->limit_200($description);	
			
		$image = wp_get_attachment_url( get_post_thumbnail_id( get_the_ID() ) );
		
		
		?>
			<?php if(is_singular() || is_tax()): ?>
	
				<meta property="og:site_name" content="<?php echo esc_attr(get_bloginfo('name'));?>" />
				<meta property="og:type" content="<?php echo esc_attr(is_singular('post') ? 'article' : 'website'); ?>" />
				<meta property="og:title" content="<?php echo esc_attr($title); ?>" />
				<meta property="og:url" content="<?php echo esc_url($url); ?>" />
				
				<?php if($description != null): ?>
					<meta name="description" content="<?php echo esc_attr($description);?>" />
					<meta property="og:description" content="<?php echo esc_attr($description);?>" />
				<?php endif; ?>
	
				<?php if(has_post_thumbnail() && !is_tax()): ?>
					<meta property="og:image" content="<?php echo esc_url($image);?>" />
					<meta itemprop="image" content="<?php echo esc_url($image);?>" />
				<?php endif; ?>
			<?php endif; ?>
	
		<?php
	}
	

	function remove_hentry( array $classes) : array {

		if ( !is_single() ) {
			$classes = array_diff( $classes, array( 'hentry' ) );
		}
		if(is_singular('post'))
		{
			$classes[] = 'bottom-40';
		}
		if(is_home())
		{
			$classes[] = 'bottom-40';
		}
		return $classes;
	}
	

	function add_svg_support(array $mimes) : array {
		$mimes['svg'] = 'image/svg+xml';
		return $mimes;
	}
	

	function minimalizr_scripts() : void {
	
		if(is_admin()) return;
		
		$theme_url = get_template_directory_uri();

		if ( ! is_customize_preview() ) {
			$jquery_version = '4.1.0';
			wp_deregister_script( 'jquery' );
			wp_deregister_script( 'jquery-core' );
			wp_deregister_script( 'jquery-migrate' );

			wp_register_script( 'jquery-core', $theme_url . "/js/jquery-{$jquery_version}.slim.min.js", [], $jquery_version );
			wp_register_script( 'jquery', false, [ 'jquery-core' ], $jquery_version );
			wp_add_inline_script( 'jquery-core', $this->js_temp_fixes(), 'after' );
		}
		
		wp_enqueue_script(
			'minimalizr',
			$theme_url . '/js/minimalizr.js',
			['jquery'],
			$this->version,
			[
				'in_footer' => true,
				'strategy' => 'defer',
			]
		);
	}
	

	function minimalizr_editor_styles() : void {
		if(is_admin())
		{
			$theme_url = get_template_directory_uri();
			wp_enqueue_style( 'minimalLayout', $theme_url.'/css/minimal-layout.css', [], $this->version);
		}
	}

	function minimalizr_styles() : void {
	
		if(is_admin()){
			return;
		};

		$theme_url = get_template_directory_uri();
	
		wp_enqueue_style( 'minimalLayout', $theme_url.'/css/minimal-layout.css', [], $this->version);
		wp_enqueue_style( 'minimalizr-style', get_stylesheet_uri(), array( 'minimalLayout'), $this->version);		
		wp_add_inline_style( 'minimalizr-style', $this->get_inline_css('media-query'));
		wp_enqueue_style( 'dashicons' );
	}
	
	
	function widgets_init() : void {
		$sidebarLabel = [
			__( 'Footer 1', 'minimalizr' ),
			__( 'Footer 2', 'minimalizr' ),
			__( 'Footer 3', 'minimalizr' ),
			__( 'Footer 4', 'minimalizr' ),
			__( 'Page', 'minimalizr' ),
			__( 'Blog', 'minimalizr' )
		];

		$total = count($sidebarLabel);
	
		for($x = 0; $x < $total; $x++)
		{
			register_sidebar([
				'name' => esc_html($sidebarLabel[$x]),
				'id'  => esc_attr('sidebar-' . ($x+1)),
				'description' => '',
				'before_widget' => '<aside id="%1$s" class="widget %2$s">',
				'after_widget' => '</aside>',
				'before_title' => '<div class="widget-title">',
				'after_title' => '</div>'
			]);	
		}
	}
	

	function get_custom_headers() : array {
		return [
			'width' => 100,
			'height' => 40,
			'flex-height' => true,
			'flex-width' => true,
			'uploads' => true,
			'random-default' => false,
			'header-text' => false,
			'wp-head-callback' => '',
			'admin-head-callback' => '',
			'admin-preview-callback' => '',
		];
	}

	function after_setup_theme() : void {

		load_theme_textdomain( 'minimalizr', $this->theme_directory . '/languages' );
		add_theme_support( 'title-tag' );
		register_nav_menus(array('primary' => 'Primary Menu'));
		add_theme_support( 'custom-header', $this->get_custom_headers());
		add_theme_support('post-thumbnails');
		add_theme_support('html5', array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption'));
		add_theme_support( 'custom-background', apply_filters( 'minimalizr_custom_background_args', array('default-color' => 'ffffff', 'default-image' => '') ) );
		add_post_type_support( 'page', 'excerpt' );
		$GLOBALS['content_width'] = apply_filters( 'minimalizr_content_width', 640 );
	}



	public function js_temp_fixes() : string {
		return (string) file_get_contents( $this->theme_directory . '/js/temp-fixes.js' );
	}

	public function limit_200(?string $text): string
	{
		$text = str_replace('#', ' ', $text ?? '');
		$text = function_exists('mb_scrub') ? mb_scrub($text, 'UTF-8') : wp_scrub_utf8($text);
		$text = preg_replace('/\s+/u', ' ', $text) ?? $text;

		return mb_substr(trim($text), 0, 200, 'UTF-8');
	}

	public function after_switch_theme() : void {
		update_option('thumbnail_size_w', 600);
		update_option('thumbnail_size_h', 400);
		update_option('thumbnail_crop', 1);

		update_option('medium_size_w', 1200);
		update_option('medium_size_h', 800);

		update_option('large_size_w', 2400);
		update_option('large_size_h', 1600);
	}
	
	public function restrict_image_sizes (array $sizes): array {
		$allowed = ['thumbnail', 'medium', 'large'];
		foreach (array_keys($sizes) as $key) {
			if (!in_array($key, $allowed, true)) {
				unset($sizes[$key]);
			}
		}
		return $sizes;
	}


}

new Minimalizr();

<?php
if (!defined('ABSPATH')) exit;

/**
 * Ajustes SEO del catálogo de libros.
 *
 * - Corrige la URL canónica de cada libro (Yoast generaba una URL antigua
 *   /library/... que redirige 301 a la URL real /biblioteca/categoria/libro/).
 * - Genera la meta descripción a partir del subtítulo y del resumen del libro.
 * - Añade datos estructurados Schema.org de tipo Book.
 * - Evita que los buscadores indexen las URLs filtradas de la biblioteca
 *   (?q=, ?category=, ?year=), que duplican el contenido de la página base.
 *
 * Los filtros de Yoast solo se aplican si Yoast SEO está activo; el resto
 * funciona también con WordPress "a secas".
 */
class Inblue_Library_SEO {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Yoast SEO.
        add_filter('wpseo_canonical', array($this, 'book_canonical'));
        add_filter('wpseo_opengraph_url', array($this, 'book_canonical'));
        add_filter('wpseo_opengraph_type', array($this, 'book_opengraph_type'));
        add_filter('wpseo_title', array($this, 'book_document_title'));
        add_filter('wpseo_opengraph_title', array($this, 'book_document_title'));
        add_filter('wpseo_metadesc', array($this, 'book_meta_description'), 10, 2);
        add_filter('wpseo_schema_graph', array($this, 'book_schema_graph'), 10, 2);
        add_filter('wpseo_robots', array($this, 'filtered_page_robots'));

        // Núcleo de WordPress (sin Yoast).
        add_filter('get_canonical_url', array($this, 'core_book_canonical'), 10, 2);
        add_filter('pre_get_document_title', array($this, 'core_book_document_title'), 20);
        add_filter('wp_robots', array($this, 'core_filtered_page_robots'));
        add_action('wp_head', array($this, 'fallback_meta_description'), 1);
    }

    /**
     * Título del documento para las fichas de libro.
     *
     * Formato: "Título - Autor - Categoría - Editorial".
     * Si hay varios autores se muestra solo el primero seguido de "y colectivo".
     * La categoría solo se añade cuando el título no queda demasiado largo.
     *
     * @param string $title
     * @return string
     */
    public function book_document_title($title) {
        if (!is_singular('book')) {
            return $title;
        }

        $id = get_queried_object_id();
        if ('' !== trim((string) get_post_meta($id, '_yoast_wpseo_title', true))) {
            return $title;
        }

        $built = $this->build_document_title($id);
        return '' !== $built ? $built : $title;
    }

    /**
     * Respaldo del título cuando no hay plugin SEO.
     *
     * @param string $title
     * @return string
     */
    public function core_book_document_title($title) {
        if (!is_singular('book') || $this->has_seo_plugin()) {
            return $title;
        }

        $built = $this->build_document_title(get_queried_object_id());
        return '' !== $built ? $built : $title;
    }

    /**
     * @param int $id
     * @return string
     */
    private function build_document_title($id) {
        $title = trim((string) get_the_title($id));
        if ('' === $title) {
            return '';
        }

        $parts = array($title);

        $authors = $this->get_authors($id);
        if (1 === count($authors)) {
            $parts[] = $authors[0];
        } elseif (count($authors) > 1) {
            $parts[] = $authors[0] . ' ' . __('y colectivo', 'inblue-library');
        }

        $base = implode(' - ', $parts);
        $site = get_bloginfo('name');
        $full = $base . ' - ' . $site;

        $terms = wp_get_post_terms($id, 'book_category');
        if (!is_wp_error($terms) && !empty($terms)) {
            $with_category = $base . ' - ' . $terms[0]->name . ' - ' . $site;
            if ($this->title_length($with_category) <= 65) {
                $full = $with_category;
            }
        }

        return $full;
    }

    /**
     * @param string $text
     * @return int
     */
    private function title_length($text) {
        return function_exists('mb_strlen') ? mb_strlen($text) : strlen($text);
    }

    /**
     * URL canónica real del libro (con categoría), no la antigua /library/.
     *
     * @param string $canonical
     * @return string
     */
    public function book_canonical($canonical) {
        if (!is_singular('book')) {
            return $canonical;
        }

        $url = get_permalink(get_queried_object_id());
        return $url ? $url : $canonical;
    }

    /**
     * @param string        $canonical
     * @param WP_Post|int   $post
     * @return string
     */
    public function core_book_canonical($canonical, $post = null) {
        $post = get_post($post);
        if (!$post || 'book' !== $post->post_type) {
            return $canonical;
        }

        $url = get_permalink($post);
        return $url ? $url : $canonical;
    }

    /**
     * Open Graph admite el tipo "book".
     *
     * @param string $type
     * @return string
     */
    public function book_opengraph_type($type) {
        return is_singular('book') ? 'book' : $type;
    }

    /**
     * Meta descripción propia del libro salvo que se haya escrito una en Yoast.
     *
     * @param string $description
     * @param mixed  $presentation
     * @return string
     */
    public function book_meta_description($description, $presentation = null) {
        if (!is_singular('book')) {
            return $description;
        }

        $id = get_queried_object_id();
        if ('' !== trim((string) get_post_meta($id, '_yoast_wpseo_metadesc', true))) {
            return $description;
        }

        $built = $this->build_description($id);
        return '' !== $built ? $built : $description;
    }

    /**
     * Meta descripción de respaldo cuando no hay un plugin SEO activo.
     */
    public function fallback_meta_description() {
        if (!is_singular('book') || $this->has_seo_plugin()) {
            return;
        }

        $description = $this->build_description(get_queried_object_id());
        if ('' !== $description) {
            printf(
                '<meta name="description" content="%s" />' . "\n",
                esc_attr($description)
            );
        }
    }

    /**
     * Descripción breve construida con el subtítulo y el resumen del libro.
     *
     * @param int $id
     * @return string
     */
    private function build_description($id) {
        $parts = array();

        $subtitle = trim((string) get_post_meta($id, '_book_subtitle', true));
        if ('' !== $subtitle) {
            $parts[] = $subtitle;
        }

        $summary = trim((string) get_post_field('post_excerpt', $id));
        if ('' === $summary) {
            $summary = trim((string) get_post_field('post_content', $id));
        }

        $summary = wp_strip_all_tags(strip_shortcodes($summary));
        $summary = trim(preg_replace('/\s+/u', ' ', $summary));
        if ('' !== $summary && ('' === $subtitle || false === stripos($summary, $subtitle))) {
            $parts[] = $summary;
        }

        $description = trim(implode(' — ', array_filter($parts)));

        $length = function_exists('mb_strlen') ? mb_strlen($description) : strlen($description);
        if ($length > 160) {
            $cut = function_exists('mb_substr') ? mb_substr($description, 0, 157) : substr($description, 0, 157);
            $description = rtrim($cut, " \t\n\r\0\x0B.,;:—") . '…';
        }

        return $description;
    }

    /**
     * Añade el nodo Schema.org "Book" y lo enlaza con la página.
     *
     * @param array $graph
     * @param mixed $context
     * @return array
     */
    public function book_schema_graph($graph, $context = null) {
        if (!is_singular('book') || !is_array($graph)) {
            return $graph;
        }

        $id  = get_queried_object_id();
        $url = get_permalink($id);
        if (!$id || !$url) {
            return $graph;
        }

        $book_id = $url . '#book';

        $book = array(
            '@type' => 'Book',
            '@id'   => $book_id,
            'name'  => get_the_title($id),
            'url'   => $url,
        );

        $description = $this->build_description($id);
        if ('' !== $description) {
            $book['description'] = $description;
        }

        $authors = $this->get_authors($id);
        if (!empty($authors)) {
            $book['author'] = array();
            foreach ($authors as $author) {
                $book['author'][] = array(
                    '@type' => 'Person',
                    'name'  => $author,
                );
            }
        }

        $image = get_the_post_thumbnail_url($id, 'full');
        if ($image) {
            $book['image'] = $image;
        }

        $isbn = trim((string) get_post_meta($id, '_book_isbn', true));
        if ('' !== $isbn) {
            $book['isbn'] = $isbn;
        }

        $pages = trim((string) get_post_meta($id, '_book_pages', true));
        if ('' !== $pages && ctype_digit($pages) && (int) $pages > 0) {
            $book['numberOfPages'] = (int) $pages;
        }

        $language = $this->get_schema_language((string) get_post_meta($id, '_book_language', true));
        if ('' !== $language) {
            $book['inLanguage'] = $language;
        }

        $publisher = trim((string) get_post_meta($id, '_book_publisher', true));
        $book['publisher'] = array(
            '@type' => 'Organization',
            'name'  => '' !== $publisher ? $publisher : get_bloginfo('name'),
        );

        $pub_date = trim((string) get_post_meta($id, '_book_pub_date', true));
        if ('' !== $pub_date) {
            $timestamp = strtotime($pub_date);
            if ($timestamp) {
                $book['datePublished'] = gmdate('Y-m-d', $timestamp);
            }
        }

        $book['bookFormat'] = 'https://schema.org/EBook';

        foreach ($graph as &$node) {
            if (!is_array($node) || empty($node['@type'])) {
                continue;
            }
            $types = (array) $node['@type'];
            if (in_array('WebPage', $types, true) && empty($node['mainEntity'])) {
                $node['mainEntity'] = array('@id' => $book_id);
            }
        }
        unset($node);

        $graph[] = $book;

        return $graph;
    }

    /**
     * @param int $id
     * @return string[]
     */
    private function get_authors($id) {
        $raw = (string) get_post_meta($id, '_book_authors', true);
        if ('' === trim($raw)) {
            return array();
        }

        $authors = array_map('trim', explode(',', $raw));
        return array_values(array_filter($authors));
    }

    /**
     * @param string $language
     * @return string
     */
    private function get_schema_language($language) {
        $map = array(
            'es' => 'es',
            'en' => 'en',
            'pt' => 'pt',
            'fr' => 'fr',
        );

        return isset($map[$language]) ? $map[$language] : '';
    }

    /**
     * ¿La URL actual es la biblioteca con filtros de búsqueda?
     *
     * @return bool
     */
    private function is_filtered_library_page() {
        if (is_admin() || !is_page()) {
            return false;
        }

        $library_id = Inblue_CPT::get_library_base_page_id();
        if (!$library_id || !is_page($library_id)) {
            return false;
        }

        foreach (array('q', 'category', 'year') as $key) {
            if (!isset($_GET[$key]) || !is_scalar($_GET[$key])) {
                continue;
            }
            if ('' !== trim((string) wp_unslash($_GET[$key]))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param string $robots
     * @return string
     */
    public function filtered_page_robots($robots) {
        return $this->is_filtered_library_page() ? 'noindex, follow' : $robots;
    }

    /**
     * @param array $robots
     * @return array
     */
    public function core_filtered_page_robots($robots) {
        if ($this->is_filtered_library_page()) {
            $robots['noindex'] = true;
            $robots['follow']  = true;
        }

        return $robots;
    }

    /**
     * @return bool
     */
    private function has_seo_plugin() {
        return defined('WPSEO_VERSION')
            || defined('RANK_MATH_VERSION')
            || defined('AIOSEO_VERSION')
            || defined('SEOPRESS_VERSION');
    }
}

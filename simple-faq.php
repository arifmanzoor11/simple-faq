<?php
/**
 * Plugin Name: Simple FAQ
 * Plugin URI: https://waveink.co.uk/plugins/
 * Description: Create reusable FAQ groups and display them anywhere using a shortcode.
 * Version: 1.1.0
 * Author: Arif M.
 * License: GPL v2 or later
 * Text Domain: waveink.co.uk
 */
if (!defined('ABSPATH')) {
    exit;
}
class Simple_FAQ {
    public function __construct() {
        add_action('add_meta_boxes', [$this, 'add_metabox']);
        add_action('save_post', [$this, 'save_faqs']);
        add_action('admin_enqueue_scripts', [$this, 'admin_assets']);
        add_action('wp_enqueue_scripts', [$this, 'assets']);
        add_filter('the_content', [$this, 'append_faq']);
    }
    public function admin_assets($hook)
    {
        wp_enqueue_script( 'simple-faq-admin', plugin_dir_url(__FILE__) . 'assets/js/admin.js', [], '1.0.0', true );
    }
    /**
     * Register FAQ Group
     */
    public function register_post_type() {
        register_post_type('simple_faq', [
            'labels' => [
                'name'          => 'FAQs',
                'singular_name' => 'FAQ Group',
                'add_new_item'  => 'Add FAQ Group',
                'edit_item'     => 'Edit FAQ Group'
            ],
            'public' => false,
            'show_ui' => true,
            'menu_icon' => 'dashicons-editor-help',
            'supports' => ['title'],
        ]);
    }
    /**
     * Metabox
     */
    public function add_metabox() {
        $post_types = get_post_types([
            'public' => true,
        ], 'names');
        foreach ($post_types as $post_type) {
            add_meta_box(
                'simple_faq',
                'FAQs',
                [$this, 'metabox_html'],
                $post_type,
                'normal',
                'default'
            );
        }
    }
    /**
     * Metabox HTML
     */
    public function metabox_html($post) {
        wp_nonce_field('simple_faq_nonce', 'simple_faq_nonce');
        $faqs = get_post_meta($post->ID, '_simple_faqs', true);
        if (empty($faqs)) {
            $faqs = [
                [
                    'question' => '',
                    'answer'   => ''
                ]
            ];
        }
        ?>
        <style>
        .faq-row{
            border:1px solid #ddd;
            padding:15px;
            margin-bottom:15px;
            background:#fff;
        }
        .faq-row input,
        .faq-row textarea{
            width:100%;
            margin:5px 0 15px;
        }
        #add-faq{
            margin-top:10px;
        }
        </style>
        <div id="faq-wrapper">
            <?php foreach($faqs as $faq): ?>
                <div class="faq-row">
                    <strong>Question</strong>
                    <input
                        type="text"
                        name="faq_question[]"
                        value="<?php echo esc_attr($faq['question']); ?>"
                    >
                    <strong>Answer</strong>
                    <textarea
                        rows="5"
                        name="faq_answer[]"><?php echo esc_textarea($faq['answer']); ?></textarea>
                    <button class="button remove-faq">
                        Remove
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
        <button
            id="add-faq"
            class="button button-primary">
            Add FAQ
        </button>
        <script>
        document.addEventListener("DOMContentLoaded",function(){
            const wrapper=document.getElementById("faq-wrapper");
            document.getElementById("add-faq").onclick=function(e){
                e.preventDefault();
                wrapper.insertAdjacentHTML("beforeend",`
                <div class="faq-row">
                    <strong>Question</strong>
                    <input
                    type="text"
                    name="faq_question[]">
                    <strong>Answer</strong>
                    <textarea
                    rows="5"
                    name="faq_answer[]"></textarea>
                    <button class="button remove-faq">
                    Remove
                    </button>
                </div>
                `);
            };
            document.addEventListener("click",function(e){
                if(e.target.classList.contains("remove-faq")){
                    e.preventDefault();
                    e.target.closest(".faq-row").remove();
                }
            });
        });
        </script>
        <?php
    }
    /**
     * Save FAQs
     */
    public function save_faqs($post_id) {
        if (!isset($_POST['simple_faq_nonce'])) {
            return;
        }
        if (!wp_verify_nonce($_POST['simple_faq_nonce'], 'simple_faq_nonce')) {
            return;
        }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        $questions = $_POST['faq_question'] ?? [];
        $answers   = $_POST['faq_answer'] ?? [];
        $faqs = [];
        foreach ($questions as $i => $question) {
            if (empty(trim($question))) {
                continue;
            }
            $faqs[] = [
                'question' => sanitize_text_field($question),
                'answer'   => wp_kses_post($answers[$i]),
            ];
        }
        update_post_meta($post_id, '_simple_faqs', $faqs);
    }
    /**
     * Load Assets
     */
    public function assets()
    {
        wp_enqueue_style(
            'simple-faq',
            plugin_dir_url(__FILE__) . 'assets/css/faq.css',
            [],
            '1.0.0'
        );
        wp_enqueue_script(
            'simple-faq',
            plugin_dir_url(__FILE__) . 'assets/js/faq.js',
            [],
            '1.0.0',
            true
        );
    }
    /**
     * Shortcode
     *
     * [faq id="12"]
     */
    public function shortcode($atts) {
        $atts = shortcode_atts([
            'id' => 0
        ], $atts);
        $faqs = get_post_meta($atts['id'], '_simple_faqs', true);
        if (empty($faqs)) {
            return '';
        }
        ob_start();
        ?>
        <div class="simple-faq">
            <?php foreach($faqs as $faq): ?>
                <div class="simple-faq-item">
                    <div class="simple-faq-question">
                        <?php echo esc_html($faq['question']); ?>
                    </div>
                    <div class="simple-faq-answer">
                        <?php echo wpautop(wp_kses_post($faq['answer'])); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
        // JSON-LD Schema
        $schema = [
            "@context" => "https://schema.org",
            "@type" => "FAQPage",
            "mainEntity" => []
        ];
        foreach ($faqs as $faq) {
            $schema['mainEntity'][] = [
                "@type" => "Question",
                "name" => wp_strip_all_tags($faq['question']),
                "acceptedAnswer" => [
                    "@type" => "Answer",
                    "text" => wp_strip_all_tags($faq['answer'])
                ]
            ];
        }
        echo '<script type="application/ld+json">' . wp_json_encode($schema) . '</script>';
        return ob_get_clean();
    }
        public function append_faq($content){
        if(
            is_admin() ||
            !is_singular()
        ){
            return $content;
        }
        global $post;
        $faqs = get_post_meta(
            $post->ID,
            '_simple_faqs',
            true
        );
        if(empty($faqs)){
            return $content;
        }
        ob_start();
        ?>
        <div class="simple-faq">
            <h2>Frequently Asked Questions</h2>
            <?php foreach($faqs as $faq): ?>
                <div class="simple-faq-item">
                    <div class="simple-faq-question">
                        <?php echo esc_html($faq['question']); ?>
                    </div>
                    <div class="simple-faq-answer">
                        <?php echo wpautop(wp_kses_post($faq['answer'])); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
        return $content . ob_get_clean();
    }
}
new Simple_FAQ();
<?php
if ( ! defined( 'WPINC' ) ) exit;

/**
 * Class Name: wp_bootstrap_navwalker
 * GitHub URI: https://github.com/twittem/wp-bootstrap-navwalker
 * Description: A custom WordPress nav walker class to implement the Bootstrap 3 navigation style in a custom theme using the WordPress built in menu manager.
 * Version: 2.0.4
 * Author: Edward McIntyre - @twittem
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 */

#[AllowDynamicProperties]
class wp_bootstrap_navwalker extends Walker_Nav_Menu {

    public function start_lvl(&$output, $depth = 0, $args = []) {
        $indent = str_repeat("\t", $depth);
        $output .= "\n$indent<ul class=\" dropdown-menu hidden\">\n";
    }

    public function start_el(&$output, $item, $depth = 0, $args = [], $id = 0) {

        $indent = $depth ? str_repeat("\t", $depth) : '';
        $class_names = '';

        $classes = empty($item->classes) ? [] : (array) $item->classes;
        $classes[] = 'menu-item-' . $item->ID;

        if ($depth === 0) {
            $menu_weight = get_theme_mod('minimalizr_menu_weight');
            if ($menu_weight) {
                $classes[] = $menu_weight;
            }
        }
		else
		{
			//normalizes dropdown
			$classes[] = 'normal';
		}

        $class_names = join(' ', apply_filters('nav_menu_css_class', array_filter($classes), $item, $args));
        if (!empty($args->has_children)) $class_names .= ' dropdown';
        if (in_array('current-menu-item', $classes)) $class_names .= ' active';

        $class_names = $class_names ? ' class="' . esc_attr($class_names) . '"' : '';
        $id = apply_filters('nav_menu_item_id', 'menu-item-' . $item->ID, $item, $args);
        $id = $id ? ' id="' . esc_attr($id) . '"' : '';

        $output .= $indent . '<li' . $id . $class_names . '>';

        $atts = array(
            'href' => !empty($item->url) ? $item->url : '',
            'title' => !empty($item->title) ? $item->title : '',
            'target' => !empty($item->target) ? $item->target : '',
            'rel' => !empty($item->xfn) ? $item->xfn : '',
            'attr_title' => !empty($item->attr_title) ? $item->attr_title : '',
            'class' => !empty($item->class) ? $item->class : ''
        );

        $atts['aria-current'] = !empty($item->current) || in_array('current-menu-item', $classes, true) ? 'page' : '';
        $atts = apply_filters('nav_menu_link_attributes', $atts, $item, $args);

        $has_submenu = $depth === 0 && !empty($args->has_children);
        $disclosure_only = $has_submenu && (
            in_array('pll-parent-menu-item', $classes, true)
            || empty($atts['href']) || $atts['href'] === '#'
        );
        if ($disclosure_only) {
            unset($atts['href'], $atts['target'], $atts['rel'], $atts['aria-current']);
            $atts['type'] = 'button';
            $atts['class'] = trim(($atts['class'] ?? '') . ' dropdown-toggle dropdown-label');
            $atts['data-toggle'] = 'dropdown';
            $atts['aria-expanded'] = 'false';
        }

        $attributes = '';
        foreach ($atts as $attr => $value) {
            if (!empty($value) && $attr !== "title") {
                if ($attr === 'attr_title') {
                    $attr = 'title';
                }
                $value = ('href' === $attr) ? esc_url($value) : esc_attr($value);
                $attributes .= ' ' . $attr . '="' . $value . '"';
            }
        }

        $title = apply_filters('the_title', $item->title, $item->ID);
        $caret = '<small class="caret inline-block text-muted" aria-hidden="true">&#9660;</small>';
        $tag = $disclosure_only ? 'button' : 'a';
        $item_output = $args->before;
        $item_output .= '<' . $tag . $attributes . '>';
        $item_output .= $args->link_before . $title . $args->link_after;
        $item_output .= ($disclosure_only ? $caret : '') . '</' . $tag . '>';
        if ($has_submenu && !$disclosure_only) {
            $label = sprintf(__('Toggle submenu for %s', 'minimalizr'), wp_strip_all_tags($title));
            $item_output .= '<button type="button" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false" aria-label="' . esc_attr($label) . '">' . $caret . '</button>';
        }
        $item_output .= $args->after;

        $output .= apply_filters('walker_nav_menu_start_el', $item_output, $item, $depth, $args);
    }

    public function display_element($element, &$children_elements, $max_depth, $depth, $args, &$output) {
        $id_field = $this->db_fields['id'];

        if (is_object($args[0])) {
            $args[0]->has_children = !empty($children_elements[$element->$id_field]);
        }

        parent::display_element($element, $children_elements, $max_depth, $depth, $args, $output);
    }

    public static function fallback($args) {
        if (!current_user_can('edit_theme_options')) {
            return;
        }

        $menu_id = isset($args['menu_id']) ? $args['menu_id'] : '';
        $menu_class = isset($args['menu_class']) ? $args['menu_class'] : '';
        $items_wrap = isset($args['items_wrap']) ? $args['items_wrap'] : '';

        $fallback_item = '<li><a href="' . esc_url(admin_url('nav-menus.php')) . '"><span class="dashicons dashicons-plus"></span>' . esc_html(__('Menu', 'minimalizr')) . '</a></li>';

        if ($items_wrap) {
            echo sprintf(
                $items_wrap,
                esc_attr($menu_id),
                esc_attr($menu_class),
                $fallback_item
            );
            return;
        }

        $attributes = '';
        if ($menu_id) {
            $attributes .= ' id="' . esc_attr($menu_id) . '"';
        }
        if ($menu_class) {
            $attributes .= ' class="' . esc_attr($menu_class) . '"';
        }

        echo '<ul' . $attributes . '>' . $fallback_item . '</ul>';
    }
}

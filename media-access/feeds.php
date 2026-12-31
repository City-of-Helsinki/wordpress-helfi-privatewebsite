<?php

namespace CityOfHelsinki\WordPress\PrivateWebsite;

add_action('do_feed', __NAMESPACE__ . '\\privatewebsite_disable_rss_feeds', 1);
add_action('do_feed_rdf', __NAMESPACE__ . '\\privatewebsite_disable_rss_feeds', 1);
add_action('do_feed_rss', __NAMESPACE__ . '\\privatewebsite_disable_rss_feeds', 1);
add_action('do_feed_rss2', __NAMESPACE__ . '\\privatewebsite_disable_rss_feeds', 1);
add_action('do_feed_atom', __NAMESPACE__ . '\\privatewebsite_disable_rss_feeds', 1);
add_action('do_feed_rss2_comments', __NAMESPACE__ . '\\privatewebsite_disable_rss_feeds', 1);
add_action('do_feed_atom_comments', __NAMESPACE__ . '\\privatewebsite_disable_rss_feeds', 1);

function privatewebsite_disable_rss_feeds() {
    if ( protection_enabled() ) {
        wp_die( __('No feed available, please visit our <a href="'. get_bloginfo('url') .'">homepage</a>!') );
    }
}

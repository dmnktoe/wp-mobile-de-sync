<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_Share {
	/**
	 * @param string $url
	 * @param string $title
	 * @param int    $post_id
	 * @return array<string, array{label:string,url:string,icon:string}>
	 */
	public static function links( $url, $title, $post_id = 0 ) {
		$url   = (string) $url;
		$title = wp_specialchars_decode( (string) $title, ENT_QUOTES );

		$links = array(
			'whatsapp' => array(
				'label' => 'WhatsApp',
				'url'   => 'https://wa.me/?text=' . rawurlencode( $title . ' ' . $url ),
				'icon'  => 'whatsapp',
			),
			'facebook' => array(
				'label' => 'Facebook',
				'url'   => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $url ),
				'icon'  => 'facebook',
			),
			'email'    => array(
				'label' => __( 'E-mail', 'wp-mobile-de-sync' ),
				'url'   => 'mailto:?subject=' . rawurlencode( $title ) . '&body=' . rawurlencode( $title . "\n" . $url ),
				'icon'  => 'mail',
			),
		);

		$links = apply_filters( 'wmds_share_links', $links, (int) $post_id, $url, $title );

		$out = array();
		foreach ( (array) $links as $key => $link ) {
			if ( ! is_array( $link ) || empty( $link['url'] ) || empty( $link['label'] ) ) {
				continue;
			}

			$out[ (string) $key ] = array(
				'label' => (string) $link['label'],
				'url'   => (string) $link['url'],
				'icon'  => isset( $link['icon'] ) ? (string) $link['icon'] : 'share',
			);
		}

		return $out;
	}

	/**
	 * @param string $url
	 * @return bool
	 */
	public static function opens_window( $url ) {
		return 0 === strpos( (string) $url, 'http' );
	}
}

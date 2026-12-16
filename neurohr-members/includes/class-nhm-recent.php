<?php
/**
 * Recently viewed: articles, cases, news and other content a logged-in member opened, with how far
 * they scrolled (for "Continue Reading" on the Dashboard). Stored in user meta nhm_recent, newest
 * first, at most 20: [ [ id, pct, t ], … ]. Pages are not counted.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NHM_Recent {

	const META = 'nhm_recent';
	const MAX  = 20;

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'tracker' ), 30 );
	}

	/** Post types that count: public ones except pages and attachments. */
	public static function types() {
		$types = array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'page', 'attachment' ) ) );
		return (array) apply_filters( 'nhm_recent_types', $types );
	}

	public static function routes() {
		register_rest_route(
			'nhm/v1',
			'/recent',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest' ),
				'permission_callback' => function () {
					return is_user_logged_in();
				},
				'args'                => array(
					'id'  => array( 'type' => 'integer', 'required' => true ),
					'pct' => array( 'type' => 'integer', 'default' => 0 ),
				),
			)
		);
	}

	public static function rest( $req ) {
		$ok = self::record( get_current_user_id(), (int) $req['id'], (int) $req['pct'] );
		return new WP_REST_Response( array( 'ok' => $ok ), $ok ? 200 : 400 );
	}

	/** Remembers that the member opened $post_id and read $pct % of it (the furthest so far counts). */
	public static function record( $user_id, $post_id, $pct ) {
		$post = get_post( $post_id );
		if ( ! $user_id || ! $post || 'publish' !== $post->post_status || ! in_array( $post->post_type, self::types(), true ) ) {
			return false;
		}
		$pct  = max( 0, min( 100, (int) $pct ) );
		$list = self::raw( $user_id );
		foreach ( $list as $i => $row ) {
			if ( (int) $row['id'] === (int) $post_id ) {
				$pct = max( $pct, (int) $row['pct'] );
				unset( $list[ $i ] );
			}
		}
		array_unshift( $list, array( 'id' => (int) $post_id, 'pct' => $pct, 't' => time() ) );
		update_user_meta( $user_id, self::META, array_slice( array_values( $list ), 0, self::MAX ) );
		return true;
	}

	private static function raw( $user_id ) {
		$list = get_user_meta( $user_id, self::META, true );
		$out  = array();
		foreach ( is_array( $list ) ? $list : array() as $row ) {
			if ( is_array( $row ) && ! empty( $row['id'] ) ) {
				$out[] = array( 'id' => (int) $row['id'], 'pct' => isset( $row['pct'] ) ? (int) $row['pct'] : 0, 't' => isset( $row['t'] ) ? (int) $row['t'] : 0 );
			}
		}
		return $out;
	}

	/**
	 * Recently viewed items the member can still open: [ id, title, url, pct, t ]. With $unfinished,
	 * only those read less than 90%.
	 */
	public static function get( $user_id, $limit = 3, $unfinished = true ) {
		$out = array();
		foreach ( self::raw( $user_id ) as $row ) {
			if ( $unfinished && $row['pct'] >= 90 ) {
				continue;
			}
			$post = get_post( $row['id'] );
			if ( ! $post || 'publish' !== $post->post_status ) {
				continue;
			}
			$out[] = array(
				'id'    => $row['id'],
				'title' => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
				'url'   => (string) get_permalink( $post->ID ),
				'pct'   => $row['pct'],
				't'     => $row['t'],
			);
			if ( count( $out ) >= $limit ) {
				break;
			}
		}
		return $out;
	}

	/** A small script on content pages: sends the post and how far the member has scrolled. */
	public static function tracker() {
		if ( ! is_user_logged_in() || ! is_singular( self::types() ) ) {
			return;
		}
		$id  = (int) get_queried_object_id();
		$url = esc_url_raw( rest_url( 'nhm/v1/recent' ) );
		$js  = '(function(){var id=' . $id . ',url=' . wp_json_encode( $url ) . ',nonce=' . wp_json_encode( wp_create_nonce( 'wp_rest' ) ) . ',best=0,sent=-1;'
			. 'function pct(){var a=document.querySelector(".nh-article__content,.entry-content,article")||document.body,r=a.getBoundingClientRect(),h=r.height-window.innerHeight*0.6;if(h<=0)return 100;return Math.max(0,Math.min(100,Math.round(-r.top/h*100)));}'
			. 'function send(){if(best===sent)return;sent=best;var f=new FormData();f.append("id",id);f.append("pct",best);f.append("_wpnonce",nonce);if(navigator.sendBeacon){navigator.sendBeacon(url,f);}else{fetch(url,{method:"POST",body:f,credentials:"same-origin",keepalive:true});}}'
			. 'window.addEventListener("scroll",function(){var p=pct();if(p>best)best=p;},{passive:true});'
			. 'document.addEventListener("visibilitychange",function(){if(document.visibilityState==="hidden")send();});window.addEventListener("pagehide",send);'
			. 'setTimeout(function(){best=Math.max(best,pct());send();},4000);})();';
		wp_register_script( 'nhm-recent', false, array(), NHM_VERSION, true );
		wp_enqueue_script( 'nhm-recent' );
		wp_add_inline_script( 'nhm-recent', $js );
	}
}

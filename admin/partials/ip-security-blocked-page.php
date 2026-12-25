<?php
/**
 * Standalone, responsive, customizable Access Denied page for blocked visitors.
 *
 * Variables passed from Srkp_RBAM_IP_Security_Engine::render_blocked_page():
 *   $title, $description, $background, $logo_url, $contact, $ref_id, $visitor_ip, $site_name
 *
 * @since      1.1.0
 * @package    Srkp_Role_Based_Admin_Menu
 * @subpackage Srkp_Role_Based_Admin_Menu/admin/partials
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Sanitize CSS background value (allow hex colors, rgb/rgba, linear-gradient, or https/http image URLs).
$srkp_bg_style = 'background: #0f172a;';
$bg_trimmed    = trim( (string) $background );
if ( preg_match( '/^#[0-9a-fA-F]{3,8}$/', $bg_trimmed ) ) {
	$srkp_bg_style = 'background: ' . $bg_trimmed . ';';
} elseif ( preg_match( '/^https?:\/\/[^\s"\'()]+$/i', $bg_trimmed ) ) {
	$srkp_bg_style = 'background: #0f172a url(' . esc_url( $bg_trimmed ) . ') center/cover no-repeat fixed;';
} elseif ( preg_match( '/^(linear-gradient|radial-gradient)\([a-zA-Z0-9\s,#%().-]+\)$/', $bg_trimmed ) ) {
	$srkp_bg_style = 'background: ' . $bg_trimmed . ';';
}
?><!DOCTYPE html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
<head>
	<meta charset="<?php echo esc_attr( get_option( 'blog_charset', 'UTF-8' ) ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta name="robots" content="noindex,nofollow">
	<title><?php echo esc_html( $title ); ?> &mdash; <?php echo esc_html( $site_name ); ?></title>
	<style>
		*, *::before, *::after { box-sizing: border-box; }
		body {
			margin: 0;
			min-height: 100vh;
			display: flex;
			align-items: center;
			justify-content: center;
			padding: 24px;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
			color: #0f172a;
			<?php echo $srkp_bg_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Strictly validated above. ?>
		}
		.srkp-blocked-card {
			width: 100%;
			max-width: 520px;
			background: rgba(255, 255, 255, 0.97);
			border-radius: 18px;
			padding: 44px 36px;
			text-align: center;
			box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.45);
			border: 1px solid rgba(255, 255, 255, 0.4);
		}
		.srkp-blocked-logo {
			max-height: 54px;
			max-width: 220px;
			margin: 0 auto 22px;
			display: block;
		}
		.srkp-blocked-icon {
			width: 68px;
			height: 68px;
			margin: 0 auto 22px;
			border-radius: 50%;
			background: #fee2e2;
			color: #dc2626;
			display: flex;
			align-items: center;
			justify-content: center;
		}
		.srkp-blocked-icon svg { width: 34px; height: 34px; }
		h1 {
			margin: 0 0 12px;
			font-size: 28px;
			font-weight: 800;
			letter-spacing: -0.02em;
			color: #1e1b4b;
		}
		.srkp-blocked-desc {
			margin: 0 0 26px;
			font-size: 15px;
			line-height: 1.6;
			color: #475569;
		}
		.srkp-blocked-meta {
			background: #f8fafc;
			border: 1px solid #e2e8f0;
			border-radius: 12px;
			padding: 16px 18px;
			margin-bottom: 22px;
			display: flex;
			flex-direction: column;
			gap: 8px;
			font-size: 13px;
			color: #475569;
		}
		.srkp-blocked-meta-row {
			display: flex;
			justify-content: space-between;
			align-items: center;
			gap: 12px;
		}
		.srkp-blocked-meta code {
			background: #eef2ff;
			color: #3730a3;
			font-weight: 700;
			font-size: 13px;
			padding: 3px 10px;
			border-radius: 6px;
			letter-spacing: 0.04em;
		}
		.srkp-blocked-contact {
			font-size: 13px;
			color: #64748b;
			margin: 0;
		}
		.srkp-blocked-contact a {
			color: #4f46e5;
			font-weight: 600;
			text-decoration: none;
		}
		.srkp-blocked-contact a:hover { text-decoration: underline; }
		.srkp-blocked-footer {
			margin-top: 24px;
			padding-top: 16px;
			border-top: 1px solid #e2e8f0;
			font-size: 11px;
			color: #94a3b8;
		}
	</style>
</head>
<body>
	<main class="srkp-blocked-card" role="alert">
		<?php if ( ! empty( $logo_url ) ) : ?>
			<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $site_name ); ?>" class="srkp-blocked-logo">
		<?php endif; ?>

		<div class="srkp-blocked-icon" aria-hidden="true">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
				<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
				<line x1="15" y1="9" x2="9" y2="15"/>
				<line x1="9" y1="9" x2="15" y2="15"/>
			</svg>
		</div>

		<h1><?php echo esc_html( $title ); ?></h1>
		<p class="srkp-blocked-desc"><?php echo nl2br( esc_html( $description ) ); ?></p>

		<div class="srkp-blocked-meta">
			<div class="srkp-blocked-meta-row">
				<span><?php esc_html_e( 'Reference ID', 'srkp-role-based-admin-menu' ); ?></span>
				<code><?php echo esc_html( $ref_id ); ?></code>
			</div>
			<?php if ( '' !== $visitor_ip ) : ?>
				<div class="srkp-blocked-meta-row">
					<span><?php esc_html_e( 'Your IP Address', 'srkp-role-based-admin-menu' ); ?></span>
					<code><?php echo esc_html( $visitor_ip ); ?></code>
				</div>
			<?php endif; ?>
			<div class="srkp-blocked-meta-row">
				<span><?php esc_html_e( 'Timestamp (UTC)', 'srkp-role-based-admin-menu' ); ?></span>
				<span><?php echo esc_html( gmdate( 'Y-m-d H:i:s' ) ); ?></span>
			</div>
		</div>

		<?php if ( ! empty( $contact ) ) : ?>
			<p class="srkp-blocked-contact">
				<?php esc_html_e( 'Need assistance? Contact:', 'srkp-role-based-admin-menu' ); ?>
				<?php if ( is_email( $contact ) ) : ?>
					<a href="mailto:<?php echo esc_attr( $contact ); ?>"><?php echo esc_html( $contact ); ?></a>
				<?php else : ?>
					<strong><?php echo esc_html( $contact ); ?></strong>
				<?php endif; ?>
			</p>
		<?php endif; ?>

		<div class="srkp-blocked-footer">
			<?php echo esc_html( $site_name ); ?> &bull; <?php esc_html_e( 'Protected by SRKP IP Security', 'srkp-role-based-admin-menu' ); ?>
		</div>
	</main>
</body>
</html>

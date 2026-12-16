<?php
/**
 * Email to a user whose username was changed by someone else.
 *
 * @package SmartUsername
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends the "your username has changed" email.
 */
class SmartUsername_Notifier {

	/**
	 * Send the email.
	 *
	 * @param WP_User $user   Renamed user, already reloaded.
	 * @param array   $change Change details from SmartUsername_Renamer::rename().
	 * @return bool Whether wp_mail() accepted the message.
	 */
	public static function send( $user, $change ) {
		if ( ! $user || ! is_email( $user->user_email ) ) {
			return false;
		}

		$site_name = wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES );

		/* translators: Do not translate USERNAME, OLD_USERNAME, NEW_USERNAME, SITENAME, LOGINURL, ADMIN_EMAIL: those are placeholders. */
		$template = __(
			'Hi ###USERNAME###,

The username for your account on ###SITENAME### was changed by an administrator.

Old username: ###OLD_USERNAME###
New username: ###NEW_USERNAME###

Your password has not changed. You can log in with the new username or with your email address:
###LOGINURL###

If you did not expect this change, please contact the site administrator at ###ADMIN_EMAIL###.

Regards,
###SITENAME###',
			'smartusername'
		);

		$message = str_replace(
			array( '###USERNAME###', '###OLD_USERNAME###', '###NEW_USERNAME###', '###SITENAME###', '###LOGINURL###', '###ADMIN_EMAIL###' ),
			array( $user->display_name, $change['old_login'], $change['new_login'], $site_name, wp_login_url(), get_option( 'admin_email' ) ),
			$template
		);

		$email = array(
			'to'      => $user->user_email,
			/* translators: %s: site title. */
			'subject' => sprintf( __( '[%s] Your username has been changed', 'smartusername' ), $site_name ),
			'message' => $message,
			'headers' => '',
		);

		/**
		 * Filters the email sent to a user after an administrator changes their username.
		 *
		 * @param array   $email  Keys: to, subject, message, headers.
		 * @param WP_User $user   Renamed user.
		 * @param array   $change Change details.
		 */
		$email = apply_filters( 'smartusername_notification_email', $email, $user, $change );

		return (bool) wp_mail( $email['to'], $email['subject'], $email['message'], $email['headers'] );
	}
}

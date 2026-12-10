<?php
/**
 * Self-updates from the 829 Studios GitHub releases, with stable / beta / branch channels.
 *
 * @class   Object_Sync_Sf_Updates
 * @package Object_Sync_Salesforce
 */

defined( 'ABSPATH' ) || exit;

use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

/**
 * Object_Sync_Sf_Updates class.
 */
class Object_Sync_Sf_Updates {

	/**
	 * GitHub repository the plugin updates from.
	 *
	 * @var string
	 */
	public const REPOSITORY_URL = 'https://github.com/829-Studios/829-object-sync-for-salesforce/';

	/**
	 * Stable channel — released (non-prerelease) versions only.
	 *
	 * @var string
	 */
	public const CHANNEL_STABLE = 'stable';

	/**
	 * Beta channel — newest version including pre-releases.
	 *
	 * @var string
	 */
	public const CHANNEL_BETA = 'beta';

	/**
	 * Prefix for pinning a site to pre-releases from a single branch.
	 *
	 * @var string
	 */
	public const CHANNEL_BRANCH_PREFIX = 'branch:';

	/**
	 * Number of recent releases the channel filters examine.
	 *
	 * @var int
	 */
	private const FILTER_WINDOW = 20;

	/**
	 * Build the update checker and apply the site's channel.
	 *
	 * @param  string $plugin_file Main plugin file.
	 * @return object|null Update checker instance, or null when the library is missing.
	 */
	public static function init( $plugin_file ) {
		if ( ! class_exists( PucFactory::class ) ) {
			return null;
		}

		$update_checker = PucFactory::buildUpdateChecker(
			self::REPOSITORY_URL,
			$plugin_file,
			'object-sync-for-salesforce'
		);

		self::apply_channel( $update_checker );

		return $update_checker;
	}

	/**
	 * Apply the site's update channel to the update checker.
	 *
	 * @param  object $update_checker Plugin update checker instance.
	 * @return void
	 */
	public static function apply_channel( $update_checker ) {
		$api = $update_checker->getVcsApi();

		$api->enableReleaseAssets();

		$channel = self::get_channel();

		if ( self::CHANNEL_STABLE === $channel ) {
			return;
		}

		// Read off the instance so a PUC version bump doesn't break a hardcoded namespace.
		$release_filter_all = constant( get_class( $api ) . '::RELEASE_FILTER_ALL' );

		if ( self::CHANNEL_BETA === $channel ) {
			$api->setReleaseFilter( '__return_true', $release_filter_all, self::FILTER_WINDOW );
			return;
		}

		$slug = self::get_channel_branch( $channel );

		if ( '' === $slug ) {
			return;
		}

		$api->setReleaseVersionFilter( self::branch_version_pattern( $slug ), $release_filter_all, self::FILTER_WINDOW );
	}

	/**
	 * Get the resolved update channel from the wp-config.php constant, filterable.
	 *
	 * @return string
	 */
	public static function get_channel() {
		$channel = defined( 'OBJECT_SYNC_SF_UPDATE_CHANNEL' ) ? OBJECT_SYNC_SF_UPDATE_CHANNEL : self::CHANNEL_STABLE;
		$channel = apply_filters( 'object_sync_for_salesforce_update_channel', $channel );

		return self::sanitize_channel( $channel );
	}

	/**
	 * Normalize a channel value, falling back to stable when unrecognized.
	 *
	 * @param  mixed $channel Raw channel value.
	 * @return string
	 */
	public static function sanitize_channel( $channel ) {
		// Lowercased so a miscased constant doesn't silently fall back to stable.
		$channel = is_string( $channel ) ? strtolower( trim( $channel ) ) : '';

		if ( self::CHANNEL_BETA === $channel ) {
			return self::CHANNEL_BETA;
		}

		$slug = self::branch_slug( self::get_channel_branch( $channel ) );

		if ( '' !== $slug ) {
			return self::CHANNEL_BRANCH_PREFIX . $slug;
		}

		return self::CHANNEL_STABLE;
	}

	/**
	 * Extract the branch portion of a `branch:<slug>` channel.
	 *
	 * @param  string $channel Channel value.
	 * @return string Branch slug, or an empty string for non-branch channels.
	 */
	public static function get_channel_branch( $channel ) {
		if ( ! is_string( $channel ) || 0 !== strpos( $channel, self::CHANNEL_BRANCH_PREFIX ) ) {
			return '';
		}

		return substr( $channel, strlen( self::CHANNEL_BRANCH_PREFIX ) );
	}

	/**
	 * Convert a branch name to a version-safe slug.
	 *
	 * Must stay in sync with npm-scripts/branch-slug.js, which builds the
	 * pre-release version strings this is matched against.
	 *
	 * @param  string $branch Branch name.
	 * @return string
	 */
	public static function branch_slug( $branch ) {
		if ( ! is_string( $branch ) ) {
			return '';
		}

		$slug = strtolower( $branch );
		$slug = preg_replace( '/[^a-z0-9]+/', '-', $slug );

		return trim( $slug, '-' );
	}

	/**
	 * Build the version pattern matching pre-releases from one branch (`<base>-beta.<run>.<slug>`).
	 *
	 * Anchored at both ends so `updates` doesn't match `mcp-updates`.
	 *
	 * @param  string $slug Branch slug.
	 * @return string
	 */
	public static function branch_version_pattern( $slug ) {
		return '/^\d+\.\d+\.\d+-beta\.\d+\.' . preg_quote( $slug, '/' ) . '$/';
	}
}

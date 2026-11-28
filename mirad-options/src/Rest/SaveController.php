<?php
/**
 * REST and form save controller.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Rest;

use Mirad\Options\Fields\AbstractField;
use Mirad\Options\Panel\Panel;
use Mirad\Options\Panel\PanelRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Handles saving, resetting and reading panels.
 */
final class SaveController {

	/**
	 * Register REST routes.
	 */
	public static function register_routes(): void {
		register_rest_route(
			'mirad-options/v1',
			'/panels/(?P<panel_id>[a-zA-Z0-9_-]+)',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( self::class, 'read' ),
					'permission_callback' => array( self::class, 'permission' ),
					'args'                => self::route_args(),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( self::class, 'save' ),
					'permission_callback' => array( self::class, 'permission' ),
					'args'                => self::route_args(),
				),
			)
		);

		register_rest_route(
			'mirad-options/v1',
			'/panels/(?P<panel_id>[a-zA-Z0-9_-]+)/reset',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( self::class, 'reset' ),
				'permission_callback' => array( self::class, 'permission' ),
				'args'                => self::route_args(),
			)
		);

		register_rest_route(
			'mirad-options/v1',
			'/nonce',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => static function () {
					return array( 'nonce' => wp_create_nonce( 'wp_rest' ) );
				},
				'permission_callback' => static function () {
					return is_user_logged_in();
				},
			)
		);
	}

	/**
	 * Shared route args.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function route_args(): array {
		return array(
			'panel_id' => array(
				'type'              => 'string',
				'required'          => true,
				'sanitize_callback' => 'sanitize_key',
			),
		);
	}

	/**
	 * REST permission callback.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @return true|\WP_Error
	 */
	public static function permission( \WP_REST_Request $request ) {
		$panel = PanelRegistry::get( (string) $request['panel_id'] );

		if ( ! $panel ) {
			return new \WP_Error(
				'mirad_not_found',
				__( 'Panel not found.', 'mirad-options' ),
				array( 'status' => 404 )
			);
		}

		if ( ! current_user_can( $panel->capability() ) ) {
			return new \WP_Error(
				'mirad_forbidden',
				__( 'You are not allowed to change these settings.', 'mirad-options' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Read panel values.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function read( \WP_REST_Request $request ) {
		$panel = PanelRegistry::get( (string) $request['panel_id'] );

		if ( ! $panel ) {
			return new \WP_Error( 'mirad_not_found', __( 'Panel not found.', 'mirad-options' ), array( 'status' => 404 ) );
		}

		return new \WP_REST_Response(
			array(
				'success' => true,
				'values'  => $panel->get_values(),
			),
			200
		);
	}

	/**
	 * Save panel values.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function save( \WP_REST_Request $request ) {
		$panel = PanelRegistry::get( (string) $request['panel_id'] );

		if ( ! $panel ) {
			return new \WP_Error( 'mirad_not_found', __( 'Panel not found.', 'mirad-options' ), array( 'status' => 404 ) );
		}

		$max_payload = (int) apply_filters( 'mirad_options/max_payload', 1048576 );

		if ( $max_payload > 0 && strlen( (string) $request->get_body() ) > $max_payload ) {
			return new \WP_Error( 'mirad_payload_too_large', __( 'The request is too large.', 'mirad-options' ), array( 'status' => 413 ) );
		}

		$params   = $request->get_json_params();
		$incoming = is_array( $params ) && isset( $params['values'] ) ? $params['values'] : null;

		if ( ! is_array( $incoming ) ) {
			return new \WP_Error( 'mirad_bad_payload', __( 'Invalid data.', 'mirad-options' ), array( 'status' => 400 ) );
		}

		$before = $panel->storage()->get_all( $panel->id() );
		$clean  = array();

		foreach ( $panel->data_fields() as $field_id => $field ) {
			if ( ! array_key_exists( $field_id, $incoming ) || ! $field->user_can_edit() ) {
				continue;
			}

			$clean[ $field_id ] = $field->sanitize( $incoming[ $field_id ] );
		}

		$effective = array_merge( $before, $clean );
		$filtered  = array();
		$errors    = array();

		foreach ( $clean as $field_id => $value ) {
			$field = $panel->data_fields()[ $field_id ];

			if ( ! self::dependency_met( $field, $effective ) ) {
				continue;
			}

			$valid = $field->validate( $value );

			if ( is_wp_error( $valid ) ) {
				$errors[ $field_id ] = $valid->get_error_messages();
				continue;
			}

			$filtered[ $field_id ] = $value;
		}

		if ( ! empty( $errors ) ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'code'    => 'validation_failed',
					'message' => __( 'Some fields need attention.', 'mirad-options' ),
					'errors'  => $errors,
				),
				422
			);
		}

		$filtered = (array) apply_filters( 'mirad_options/before_save', $filtered, $panel->id() );

		$changed = false;

		foreach ( $filtered as $field_id => $value ) {
			if ( ! array_key_exists( $field_id, $before ) || $before[ $field_id ] !== $value ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseNotEqual -- Deep array comparison.
				$changed = true;
				break;
			}
		}

		if ( ! $changed ) {
			return new \WP_REST_Response(
				array(
					'success' => true,
					'code'    => 'no_changes',
					'message' => __( 'There was nothing to save.', 'mirad-options' ),
					'values'  => $panel->get_values(),
				),
				200
			);
		}

		$saved = $panel->storage()->update( $panel->id(), $filtered );

		if ( ! $saved ) {
			return new \WP_Error( 'mirad_save_failed', __( 'The settings could not be saved.', 'mirad-options' ), array( 'status' => 500 ) );
		}

		do_action( 'mirad_options/saved', $panel->id(), $filtered );

		return new \WP_REST_Response(
			array(
				'success' => true,
				'code'    => 'saved',
				'message' => __( 'Changes saved successfully.', 'mirad-options' ),
				'values'  => $panel->get_values(),
			),
			200
		);
	}

	/**
	 * Reset a panel or a single section.
	 *
	 * @param \WP_REST_Request $request Request.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function reset( \WP_REST_Request $request ) {
		$panel = PanelRegistry::get( (string) $request['panel_id'] );

		if ( ! $panel ) {
			return new \WP_Error( 'mirad_not_found', __( 'Panel not found.', 'mirad-options' ), array( 'status' => 404 ) );
		}

		$params  = $request->get_json_params();
		$params  = is_array( $params ) ? $params : array();
		$scope   = isset( $params['scope'] ) ? (string) $params['scope'] : 'all';
		$section = isset( $params['section'] ) ? sanitize_key( (string) $params['section'] ) : '';

		if ( 'section' === $scope && '' !== $section ) {
			$before = $panel->storage()->get_all( $panel->id() );
			$ids    = array();

			foreach ( $panel->sections() as $panel_section ) {
				if ( $panel_section->id() === $section ) {
					foreach ( $panel_section->fields() as $field ) {
						if ( $field->is_data_field() ) {
							$ids[] = $field->id();
						}
					}
					break;
				}
			}

			foreach ( $ids as $id ) {
				unset( $before[ $id ] );
			}

			$panel->storage()->replace( $panel->id(), $before );
		} else {
			$panel->storage()->delete( $panel->id() );
		}

		do_action( 'mirad_options/reset', $panel->id(), $scope );

		return new \WP_REST_Response(
			array(
				'success' => true,
				'code'    => 'reset',
				'message' => __( 'Settings restored to defaults.', 'mirad-options' ),
				'values'  => $panel->get_values(),
			),
			200
		);
	}

	/**
	 * Evaluate a field dependency against effective values.
	 *
	 * @param AbstractField        $field     Field.
	 * @param array<string, mixed> $effective Effective values.
	 */
	private static function dependency_met( AbstractField $field, array $effective ): bool {
		$dependency = $field->arg( 'dependency', array() );

		if ( ! is_array( $dependency ) || empty( $dependency ) ) {
			return true;
		}

		if ( isset( $dependency['conditions'] ) && is_array( $dependency['conditions'] ) ) {
			$relation = isset( $dependency['relation'] ) && 'any' === $dependency['relation'] ? 'any' : 'all';
			$results  = array();

			foreach ( $dependency['conditions'] as $condition ) {
				if ( is_array( $condition ) ) {
					$results[] = self::single_dependency_met( $condition, $effective );
				}
			}

			if ( empty( $results ) ) {
				return true;
			}

			return 'any' === $relation
				? in_array( true, $results, true )
				: ! in_array( false, $results, true );
		}

		return self::single_dependency_met( $dependency, $effective );
	}

	/**
	 * Evaluate one dependency condition.
	 *
	 * @param array<string, mixed> $dependency Dependency condition.
	 * @param array<string, mixed> $effective  Effective values.
	 */
	private static function single_dependency_met( array $dependency, array $effective ): bool {
		if ( empty( $dependency['field'] ) ) {
			return true;
		}

		$source = (string) $dependency['field'];

		if ( ! array_key_exists( $source, $effective ) ) {
			return true;
		}

		$actual   = $effective[ $source ];
		$operator = isset( $dependency['operator'] ) ? (string) $dependency['operator'] : '==';
		$expected = $dependency['value'] ?? null;

		switch ( $operator ) {
			case '==':
				return $actual == $expected; // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
			case '!=':
				return $actual != $expected; // phpcs:ignore Universal.Operators.StrictComparisons.LooseNotEqual
			case 'in':
				return in_array( $actual, (array) $expected, false ); // phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict
			case 'not_in':
				return ! in_array( $actual, (array) $expected, false ); // phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict
			case 'empty':
				return empty( $actual );
			case 'not_empty':
				return ! empty( $actual );
			case '>':
				return is_numeric( $actual ) && is_numeric( $expected ) && (float) $actual > (float) $expected;
			case '<':
				return is_numeric( $actual ) && is_numeric( $expected ) && (float) $actual < (float) $expected;
			case '>=':
				return is_numeric( $actual ) && is_numeric( $expected ) && (float) $actual >= (float) $expected;
			case '<=':
				return is_numeric( $actual ) && is_numeric( $expected ) && (float) $actual <= (float) $expected;
		}

		return true;
	}

	/**
	 * Handle the no-JS form fallback.
	 */
	public static function handle_form_post(): void {
		$panel_id = isset( $_POST['mirad_panel'] ) ? sanitize_key( wp_unslash( (string) $_POST['mirad_panel'] ) ) : '';
		$panel    = PanelRegistry::get( $panel_id );

		if ( ! $panel ) {
			wp_die( esc_html__( 'Panel not found.', 'mirad-options' ) );
		}

		$nonce = isset( $_POST['_mirad_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['_mirad_nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'mirad_save_' . $panel_id ) ) {
			wp_die( esc_html__( 'The security token has expired. Please reload the page and try again.', 'mirad-options' ) );
		}

		if ( ! current_user_can( $panel->capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'mirad-options' ) );
		}

		$raw = isset( $_POST['mirad_values'] ) && is_array( $_POST['mirad_values'] )
			? wp_unslash( $_POST['mirad_values'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized per field below.
			: array();

		$before = $panel->storage()->get_all( $panel->id() );
		$clean  = array();

		foreach ( $panel->data_fields() as $field_id => $field ) {
			if ( ! $field->user_can_edit() ) {
				continue;
			}

			if ( array_key_exists( $field_id, $raw ) ) {
				$clean[ $field_id ] = $field->sanitize( $raw[ $field_id ] );
				continue;
			}

			if ( 'switcher' === $field->field_type() ) {
				$clean[ $field_id ] = false;
				continue;
			}

			if ( in_array( $field->field_type(), array( 'select', 'buttonset' ), true ) && ! empty( $field->arg( 'multiple' ) ) ) {
				$clean[ $field_id ] = array();
			}
		}

		$effective = array_merge( $before, $clean );
		$filtered  = array();

		foreach ( $clean as $field_id => $value ) {
			$field = $panel->data_fields()[ $field_id ];

			if ( ! self::dependency_met( $field, $effective ) ) {
				continue;
			}

			if ( is_wp_error( $field->validate( $value ) ) ) {
				$redirect = add_query_arg( 'mirad_notice', 'error', $panel->menu_url() );
				wp_safe_redirect( $redirect );
				exit;
			}

			$filtered[ $field_id ] = $value;
		}

		$filtered = (array) apply_filters( 'mirad_options/before_save', $filtered, $panel->id() );
		$saved    = $panel->storage()->update( $panel->id(), $filtered );

		do_action( 'mirad_options/saved', $panel->id(), $filtered );

		$notice   = $saved ? 'saved' : 'no_changes';
		$redirect = add_query_arg( 'mirad_notice', $notice, $panel->menu_url() );

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Display the result of the no-JS form fallback.
	 */
	public static function render_form_notice(): void {
		if ( ! isset( $_GET['mirad_notice'], $_GET['page'] ) ) {
			return;
		}

		$page  = sanitize_key( wp_unslash( (string) $_GET['page'] ) );
		$valid = false;

		foreach ( PanelRegistry::all() as $panel ) {
			if ( $panel->slug() === $page ) {
				$valid = true;
				break;
			}
		}

		if ( ! $valid ) {
			return;
		}

		$notice = sanitize_key( wp_unslash( (string) $_GET['mirad_notice'] ) );

		if ( 'saved' === $notice ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Changes saved successfully.', 'mirad-options' ) . '</p></div>';
		} elseif ( 'no_changes' === $notice ) {
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__( 'There was nothing to save.', 'mirad-options' ) . '</p></div>';
		} elseif ( 'error' === $notice ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Some fields need attention. Please review the values and try again.', 'mirad-options' ) . '</p></div>';
		}
	}
}


<?php
defined( 'ABSPATH' ) || exit;

/**
 * Two screens for editors: review nominations and add businesses.
 */
class Ledger_Admin {

	const CAPABILITY = 'edit_others_posts';

	public static function hooks(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_ledger_review', array( __CLASS__, 'review' ) );
		add_action( 'admin_post_ledger_add_business', array( __CLASS__, 'add_business' ) );
	}

	public static function menu(): void {
		add_menu_page( __( 'Nominations', 'ledger-directory' ), __( 'Ledger', 'ledger-directory' ), self::CAPABILITY, 'ledger', array( __CLASS__, 'nominations_page' ), 'dashicons-book-alt', 26 );
		add_submenu_page( 'ledger', __( 'Nominations', 'ledger-directory' ), __( 'Nominations', 'ledger-directory' ), self::CAPABILITY, 'ledger', array( __CLASS__, 'nominations_page' ) );
		add_submenu_page( 'ledger', __( 'Add business', 'ledger-directory' ), __( 'Add business', 'ledger-directory' ), self::CAPABILITY, 'ledger-business', array( __CLASS__, 'business_page' ) );
	}

	public static function nominations_page(): void {
		$status = sanitize_key( wp_unslash( $_GET['status'] ?? 'pending' ) );
		$status = in_array( $status, Ledger_Nominations::STATUSES, true ) ? $status : 'pending';
		$rows   = Ledger_Nominations::by_status( $status );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Nominations', 'ledger-directory' ); ?></h1>
			<ul class="subsubsub">
				<?php foreach ( Ledger_Nominations::STATUSES as $name ) : ?>
					<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=ledger&status=' . $name ) ); ?>" <?php echo $name === $status ? 'class="current"' : ''; ?>><?php echo esc_html( ucfirst( $name ) ); ?></a>&nbsp;&nbsp;</li>
				<?php endforeach; ?>
			</ul>
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e( 'Award and business', 'ledger-directory' ); ?></th><th><?php esc_html_e( 'Reason', 'ledger-directory' ); ?></th><th><?php esc_html_e( 'From', 'ledger-directory' ); ?></th><th><?php esc_html_e( 'Decision', 'ledger-directory' ); ?></th></tr></thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="4"><?php esc_html_e( 'Nothing here yet.', 'ledger-directory' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $row['business'] ); ?></strong><br><?php echo esc_html( $row['award'] ); ?></td>
						<td><?php echo esc_html( $row['reason'] ); ?></td>
						<td><?php echo esc_html( $row['nominator_name'] ); ?><br><?php echo esc_html( $row['nominator_email'] ); ?></td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="ledger_review">
								<input type="hidden" name="id" value="<?php echo esc_attr( $row['id'] ); ?>">
								<?php wp_nonce_field( 'ledger_review_' . $row['id'] ); ?>
								<?php if ( 'approved' !== $status ) : ?>
									<button class="button button-primary" name="decision" value="approved"><?php esc_html_e( 'Approve', 'ledger-directory' ); ?></button>
								<?php endif; ?>
								<?php if ( 'rejected' !== $status ) : ?>
									<button class="button" name="decision" value="rejected"><?php esc_html_e( 'Reject', 'ledger-directory' ); ?></button>
								<?php endif; ?>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public static function review(): void {
		$id = absint( $_POST['id'] ?? 0 );
		self::require_editor( 'ledger_review_' . $id );
		Ledger_Nominations::set_status( $id, sanitize_key( wp_unslash( $_POST['decision'] ?? '' ) ) );
		wp_safe_redirect( admin_url( 'admin.php?page=ledger' ) );
		exit;
	}

	public static function business_page(): void {
		$codes  = array(
			'saved'              => __( 'Business added to the directory.', 'ledger-directory' ),
			'ledger_missing'     => __( 'Name, city and description are required.', 'ledger-directory' ),
			'ledger_category'    => __( 'Choose a category from the list.', 'ledger-directory' ),
			'ledger_duplicate'   => __( 'That business is already listed in this city.', 'ledger-directory' ),
			'ledger_database'    => __( 'The business was not saved. Please try again.', 'ledger-directory' ),
		);
		$code   = sanitize_key( wp_unslash( $_GET['result'] ?? '' ) );
		$fields = array(
			'name'    => array( __( 'Name', 'ledger-directory' ), 'text', true ),
			'city'    => array( __( 'City', 'ledger-directory' ), 'text', true ),
			'website' => array( __( 'Website', 'ledger-directory' ), 'url', false ),
			'founded' => array( __( 'Year founded', 'ledger-directory' ), 'number', false ),
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Add business', 'ledger-directory' ); ?></h1>
			<?php if ( isset( $codes[ $code ] ) ) : ?>
				<div class="notice <?php echo 'saved' === $code ? 'notice-success' : 'notice-error'; ?>"><p><?php echo esc_html( $codes[ $code ] ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ledger_add_business">
				<?php wp_nonce_field( 'ledger_add_business' ); ?>
				<table class="form-table">
					<?php foreach ( $fields as $key => $field ) : ?>
						<tr>
							<th><label for="b-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[0] ); ?></label></th>
							<td><input class="regular-text" id="b-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" type="<?php echo esc_attr( $field[1] ); ?>" <?php echo $field[2] ? 'required' : ''; ?>></td>
						</tr>
					<?php endforeach; ?>
					<tr>
						<th><label for="b-category"><?php esc_html_e( 'Category', 'ledger-directory' ); ?></label></th>
						<td><select id="b-category" name="category_id" required>
							<?php foreach ( Ledger_Businesses::categories() as $category ) : ?>
								<option value="<?php echo esc_attr( $category['id'] ); ?>"><?php echo esc_html( $category['name'] ); ?></option>
							<?php endforeach; ?>
						</select></td>
					</tr>
					<tr>
						<th><label for="b-description"><?php esc_html_e( 'Description', 'ledger-directory' ); ?></label></th>
						<td><textarea class="large-text" rows="4" id="b-description" name="description" required></textarea></td>
					</tr>
				</table>
				<?php submit_button( __( 'Add business', 'ledger-directory' ) ); ?>
			</form>
		</div>
		<?php
	}

	public static function add_business(): void {
		self::require_editor( 'ledger_add_business' );
		$result = Ledger_Businesses::create( wp_unslash( $_POST ) );
		wp_safe_redirect( admin_url( 'admin.php?page=ledger-business&result=' . ( is_wp_error( $result ) ? $result->get_error_code() : 'saved' ) ) );
		exit;
	}

	private static function require_editor( string $nonce_action ): void {
		check_admin_referer( $nonce_action );
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'ledger-directory' ), 403 );
		}
	}
}

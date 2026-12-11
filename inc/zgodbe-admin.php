<?php
/**
 * Zgodbe – polje »Vrstni red« pri kategorijah (določa vrstni red tablic in kazala).
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_term_meta(
			'category',
			'vrstni_red',
			array(
				'type'              => 'integer',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'absint',
				'auth_callback'     => static fn() => current_user_can( 'manage_categories' ),
			)
		);
	}
);

add_action(
	'category_add_form_fields',
	function () {
		wp_nonce_field( 'car_vrstni_red', 'car_vrstni_red_nonce' );
		?>
		<div class="form-field">
			<label for="car-vrstni-red"><?php esc_html_e( 'Vrstni red (Zgodbe)', 'car-modrosti' ); ?></label>
			<input type="number" min="0" name="car_vrstni_red" id="car-vrstni-red" value="">
			<p><?php esc_html_e( 'Velja za podkategorije kategorije Zgodbe: manjša številka je višje na kažipotu in v kazalu.', 'car-modrosti' ); ?></p>
		</div>
		<?php
	}
);

add_action(
	'category_edit_form_fields',
	function ( WP_Term $term ) {
		wp_nonce_field( 'car_vrstni_red', 'car_vrstni_red_nonce' );
		?>
		<tr class="form-field">
			<th scope="row"><label for="car-vrstni-red"><?php esc_html_e( 'Vrstni red (Zgodbe)', 'car-modrosti' ); ?></label></th>
			<td>
				<input type="number" min="0" name="car_vrstni_red" id="car-vrstni-red" value="<?php echo esc_attr( (string) get_term_meta( $term->term_id, 'vrstni_red', true ) ); ?>">
				<p class="description"><?php esc_html_e( 'Velja za podkategorije kategorije Zgodbe: manjša številka je višje na kažipotu in v kazalu.', 'car-modrosti' ); ?></p>
			</td>
		</tr>
		<?php
	}
);

$car_shrani_vrstni_red = static function ( int $term_id ): void {
	if ( ! isset( $_POST['car_vrstni_red_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['car_vrstni_red_nonce'] ) ), 'car_vrstni_red' ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_categories' ) || ! isset( $_POST['car_vrstni_red'] ) ) {
		return;
	}
	$v = trim( sanitize_text_field( wp_unslash( $_POST['car_vrstni_red'] ) ) );
	if ( '' === $v ) {
		delete_term_meta( $term_id, 'vrstni_red' );
	} else {
		update_term_meta( $term_id, 'vrstni_red', absint( $v ) );
	}
};
add_action( 'created_category', $car_shrani_vrstni_red );
add_action( 'edited_category', $car_shrani_vrstni_red );

<?php
/* Matrixxer Core – Modul: Digistore Affiliate */
if ( ! defined( 'ABSPATH' ) ) { exit; }
add_action( 'woocommerce_product_thumbnails', 'matrixxer_affiliate_promolink_generator', 30 );

function matrixxer_affiliate_promolink_generator() {

    global $product;
    $digistore_id = get_post_meta( $product->get_id(), 'digistore_product_id', true );

    if ( empty( $digistore_id ) ) {
        return;
    }

    $digistore_id = esc_attr( $digistore_id );
    ?>
    <div style="margin-top: 42px;">
        <p style="font-weight: normal; margin-bottom: 1px;">
            Du bist Affiliate bei Digistore24? Hol dir hier deinen Link und sichere dir 
            <span style="color: #a94442;">35 % Provision</span>
            <a href="https://matrixxer.com/partner-anmeldung/" style="font-weight: normal; font-size: 13px; text-decoration: underline;">
                (mehr Infos)
            </a>:
        </p>
        <div style="display: flex; gap: 1px; align-items: center; flex-wrap: nowrap;">
            <input type="text" id="matrixxer-aff-id-<?php echo $digistore_id; ?>" 
                   placeholder="Digistore Affiliate ID" 
                   style="padding: 10px; width: 200px; border: 1px solid #ccc; border-radius: 4px;">
            <button type="button" 
                    onclick="matrixxerGeneratePromolink('<?php echo $digistore_id; ?>')"
                    style="padding: 10px 16px; background: #a94442; color: white; border: none; border-radius: 4px; cursor: pointer; white-space: nowrap;">
                Dein Affiliate Link
            </button>
        </div>
        <p id="matrixxer-promolink-result-<?php echo $digistore_id; ?>" style="margin-top: 12px; font-weight: bold; word-break: break-all;"></p>
    </div>

    <script>
    function matrixxerGeneratePromolink(productId) {
        var input = document.getElementById('matrixxer-aff-id-' + productId);
        var result = document.getElementById('matrixxer-promolink-result-' + productId);
        var affId = input.value.trim();

        if (!affId) {
            result.innerText = 'Bitte trage deine Digistore24-ID ein.';
            return;
        }

        var link = 'https://www.checkout-ds24.com/redir/' + productId + '/' + affId;
        result.innerText = 'Dein Link: ' + link;
    }
    </script>
    <?php
}

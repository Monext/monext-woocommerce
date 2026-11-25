<?php

use Payline\Api\ApiInterface as PaylineSDK;

/**
 * Payline module for WooCommerce
 *
 * @class 		WC_Payline
 * @package		WooCommerce
 * @category	Payment Gateways
 *
 * WC tested up to: 4.0.1
 */


class WC_Gateway_Payline_NX extends WC_Abstract_Recurring_Payline_NX {

    const PAYMENT_ID = 'payline_nx';

    protected $paymentMode = 'NX';

    public $id = self::PAYMENT_ID;

    public $method_title = 'Monext NX';

    function init_form_fields()
    {
        parent::init_form_fields();

        $this->form_fields['billing_left'] = array(
            'title' => __('Billing left', 'payline'),
            'default' => '3',
            'type' => 'int',
            'description' => __('Recurring billing number. Mandatory field', 'payline')
        );

        /**
         * Contracts settings
         */
        $this->form_fields['contracts'] = array(
            'title' => __( 'CONTRACTS', 'payline' ),
            'type' => 'title'
        );

        $this->form_fields['primary_contracts'] = array(
            'title' => __('Primary contracts', 'payline'),
            'type' => 'multiselect',
            'options' => $this->getContractsList(),
            'description' => $this->getContractDescription()
        );
    }

    /**
     * @see https://docs.payline.com/pages/viewpage.action?pageId=747147142
     * @param WC_Refund|bool|WC_Order $order
     * @return mixed|void
     */
    protected function getWebPaymentRequest(WC_Order $order) {

        $requestParams = parent::getWebPaymentRequest($order);

        $billingLeft = (int)$this->settings['billing_left'];
        if(empty($billingLeft) or $billingLeft<2) {
            $billingLeft = 2;
        }
        $totalAmount = $requestParams['payment']['amount'];
        $recurringAmount = round(( $totalAmount / 100 ) / $billingLeft) * 100;
        $numberDaysCycle = $this->getDaysForCycles($this->settings['billing_cycle']);

        $requestParams['payment']['recurring']['installmentAmount'] = $recurringAmount;
        $requestParams['payment']['recurring']['firstInstallmentAmount'] = round($totalAmount - ($recurringAmount * ($billingLeft-1)));

        $requestParams['payment']['recurring']['totalInstallments'] = $billingLeft; // Nombre d’échéance

        $requestParams['payment']['recurring']['frequency'] = $this->getFrequencyForRecurringPayments($this->settings['billing_cycle']);
        $requestParams['payment']['recurring']['startDate'] = current_datetime()->modify( '+' .$numberDaysCycle. ' day' )->format( DateTime::ATOM);
        $requestParams['payment']['recurring']['installmentDate'] = current_datetime()->modify( '+' .$numberDaysCycle. ' day' )->format( 'd' );

        do_action('payline_before_do_web_payment_nx', $requestParams, $this);

        return $requestParams;
    }

    /**
     * Check if the gateway is available for use.
     *
     * @return bool
     */
    public function is_available() {

        $is_available = parent::is_available();
        $cart = WC()->cart;
        if ($is_available && $cart) {
            return $this->settings['billing_left'] > 0;
        }
        return $is_available;
    }

}

<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Products counted on the daily sheet and their selling prices (owner only).
 */
class Products extends Owner_Controller
{
    const ROUTE = 'products';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('product_model');
    }

    public function index()
    {
        $this->render('products/index', 'Products & Prices', array(
            'products' => $this->product_model->all(),
            'product'  => array(),
        ));
    }

    public function edit($id = NULL)
    {
        $this->render('products/edit', 'Edit Product', array('product' => $this->find_or_404($id)));
    }

    public function store()
    {
        $this->require_post();
        $this->validate();
        $this->product_model->create($this->input_values());
        $this->redirect_with_flash(self::ROUTE, 'Product added');
    }

    public function update($id = NULL)
    {
        $this->require_post();
        $this->find_or_404($id);
        $this->validate($id);
        $this->product_model->update($id, $this->input_values());
        $this->redirect_with_flash(self::ROUTE, 'Product updated');
    }

    /**
     * Products already counted on a sheet are hidden, not deleted, so past
     * reports stay complete.
     */
    public function delete($id = NULL)
    {
        $this->require_post();
        $this->find_or_404($id);
        if ($this->product_model->is_counted($id)) {
            $this->product_model->update($id, array('is_active' => 0));
            $this->redirect_with_flash(self::ROUTE, 'This product is on past sheets, so it was hidden instead of deleted');
        }
        $this->product_model->delete($id);
        $this->redirect_with_flash(self::ROUTE, 'Product deleted');
    }

    private function validate($id = NULL)
    {
        $this->form_validation->set_rules('name', 'Product name', array(
            'trim', 'required', 'max_length[100]',
            array('name_free', function ($name) use ($id) {
                return ! $this->product_model->value_taken('name', $name, $id);
            }),
        ), array('name_free' => 'A product with that name already exists'));
        $this->form_validation->set_rules('unit_price', 'Selling price', 'trim|required|numeric|greater_than_equal_to[0]');
        $this->form_validation->set_rules('bottles_per_case', 'Bottles in case', 'trim|is_natural');
        $this->form_validation->set_rules('ml_per_bottle', 'Mls per bottle', 'trim|is_natural');
        $this->form_validation->set_rules('margin_per_case', 'Margin per case', 'trim|numeric|greater_than_equal_to[0]');
        $this->form_validation->set_rules('sort_order', 'Position', 'trim|integer');
        $this->form_validation->set_rules('is_active', 'Status', 'in_list[0,1]');
        $this->form_validation->set_rules('returnable', 'Packaging', 'in_list[0,1]');

        if ( ! $this->form_validation->run()) {
            $this->redirect_with_validation_error($id ? self::ROUTE . '/edit/' . $id : self::ROUTE);
        }
    }

    private function input_values()
    {
        $values = $this->posted(array('name', 'unit_price', 'sort_order', 'bottles_per_case', 'ml_per_bottle', 'margin_per_case'));
        foreach (array('sort_order', 'bottles_per_case', 'ml_per_bottle') as $field) {
            $values[$field] = (int) $values[$field];
        }
        $values['margin_per_case'] = (float) $values['margin_per_case'];
        $values['is_active']  = $this->input->post('is_active') === '0' ? 0 : 1;
        $values['returnable'] = $this->input->post('returnable') === '1' ? 1 : 0;
        return $values;
    }

    private function find_or_404($id)
    {
        $product = $id ? $this->product_model->find($id) : NULL;
        if ( ! $product) {
            show_404();
        }
        return $product;
    }
}

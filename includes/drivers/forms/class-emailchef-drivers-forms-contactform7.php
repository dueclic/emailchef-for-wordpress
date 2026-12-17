<?php


class Emailchef_Drivers_Forms_ContactForm7 extends Emailchef_Drivers_Forms_Abstract
{
    public $pluginPath = 'contact-form-7/wp-contact-form-7.php';
    public $pluginName = 'Contact Form 7';

    public function getForms()
    {
        global $wpdb;
        $sql = "
    SELECT ID, post_title
    FROM $wpdb->posts
    WHERE
      (`post_type` = 'wpcf7_contact_form')
  ";
        $ret = array();
        foreach ($wpdb->get_results($sql) as $key => $row) {
            $ret[] = array(
                'id' => $row->ID,
                'title' => sprintf(__('<strong>%s</strong> - page ID %s', 'emailchef'), $row->post_title, $row->ID),
            );
        }

        return $ret;
    }

    public function getFormFields($id)
    {
        $contactForm = WPCF7_ContactForm::get_instance($id);
        if (!$contactForm) {
            return array();
        }

        // Only form-tags carrying a name attribute are submitted fields (skips submit buttons etc.).
        $tags = $contactForm->scan_form_tags(array('feature' => 'name-attr'));
        $ret = array();

        foreach ($tags as $tag) {
            if (empty($tag->name)) {
                continue;
            }
            $ret[] = array(
                'id' => $tag->name,
                'title' => $tag->name,
            );
        }

        return $ret;
    }

    public function intercept()
    {
        add_action('wpcf7_before_send_mail', array(&$this, 'intercepted'), 10, 3);
    }

    public function intercepted()
    {
        if (!isset($_POST['_wpcf7'])) {
            return;
        }
        $id = $_POST['_wpcf7'];
        $data = $_POST;

        $this->sendSubmission($id, $data);
    }
}

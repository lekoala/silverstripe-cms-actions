<?php

namespace LeKoala\CmsActions;

use SilverStripe\Core\Convert;
use SilverStripe\Forms\FormField;
use SilverStripe\Forms\LiteralField;

/**
 * Custom links to include in getCMSActions
 *
 * Link handlers are declared on the DataObject itself
 */
class CustomLink extends LiteralField
{
    use CustomButton;
    use DefaultLink;
    use ProgressiveAction;

    /**
     * Whether readonly links should render as disabled.
     *
     * This is opt-in because links often target downloads or other read-only actions
     * that should remain available when a record cannot be edited.
     *
     * @config
     * @var bool
     */
    private static $disable_on_readonly = false;

    /**
     * @var bool|null
     */
    protected $disableOnReadonly = null;

    /**
     * @var boolean
     */
    protected $noAjax = false;

    /**
     * @param string $name
     * @param string $title
     * @param string|array<mixed> $link Will default to name of link on current record if not set
     */
    public function __construct($name, $title = null, $link = null)
    {
        if ($title === null) {
            $title = FormField::name_to_label($name);
        }

        parent::__construct($name, '');

        // Reset the title later on because we passed '' to parent
        $this->title = $title;

        if ($link && is_string($link)) {
            $this->link = $link;
        } else {
            $this->link = $this->getModelLink($name, $link);
        }
    }

    /**
     * @return string
     */
    public function Type()
    {
        if ($this->progressive) {
            return 'progressive-action';
        }

        return 'custom-link';
    }

    /**
     * @param array<string,mixed> $properties
     * @return FormField|string
     */
    public function FieldHolder($properties = [])
    {
        $link = $this->link;

        $title = $this->getButtonTitle();
        $classes = [$this->extraClass()];
        if ($this->noAjax) {
            $classes[] = 'no-ajax';
        }

        $attrs = [];
        $isDisabled = $this->isEffectivelyDisabled();
        if (!$isDisabled) {
            $attrs[] = sprintf('href="%s"', $link);
        }
        if ($isDisabled) {
            $classes[] = 'disabled';
            $attrs[] = 'aria-disabled="true"';
            $attrs[] = 'tabindex="-1"';
        }

        if ($this->buttonIcon) {
            $classes[] = "font-icon";
            $classes[] = sprintf('font-icon-%s', $this->buttonIcon);
            $classes[] = "btn-mobile-collapse";
        }

        // note: links with target are never submitted through ajax
        if ($this->newWindow) {
            $attrs[] = 'target="_blank"';
        }
        if ($this->confirmation) {
            /** @var string $att */
            $att = Convert::raw2htmlatt($this->confirmation);
            $attrs[] = sprintf('data-message="%s"', $att);

            // With no ajax or progressive, use entwine to show confirm message
            if ($this->progressive || $this->getNoAjax()) {
                $classes[] = "confirm";
            } else {
                $attrs[] = 'onclick="return confirm(this.dataset.message);"';
            }
        }

        $lastIcon = null;
        if ($this->hasLastIcon()) {
            $lastIcon = $this->renderLastIcon() . ' ';
            $classes[] = "btn-mobile-collapse";
        }

        foreach ($this->attributes as $attributeKey => $attributeValue) {
            $attrs[] = sprintf('%s="%s"', $attributeKey, $attributeValue);
        }

        $content = sprintf(
            '<a class="%s" %s>%s<span class="btn__title">%s</span></a>',
            implode(' ', $classes),
            implode(' ', $attrs),
            $lastIcon,
            $title
        );
        $this->content = $content;

        return parent::FieldHolder();
    }

    /**
     * Whether this link should render as disabled when the form is readonly.
     *
     * An instance value takes precedence over the disable_on_readonly config.
     *
     * @return bool
     */
    public function getDisableOnReadonly()
    {
        if ($this->disableOnReadonly !== null) {
            return $this->disableOnReadonly;
        }
        return (bool) static::config()->get('disable_on_readonly');
    }

    /**
     * Set whether this link should render as disabled when the form is readonly.
     *
     * @param bool $disableOnReadonly
     * @return $this
     */
    public function setDisableOnReadonly($disableOnReadonly)
    {
        $this->disableOnReadonly = (bool) $disableOnReadonly;

        return $this;
    }

    /**
     * @return bool
     */
    protected function isEffectivelyDisabled()
    {
        return $this->isDisabled() || ($this->isReadonly() && $this->getDisableOnReadonly());
    }

    /**
     * Hide this action as it needs to exist to be forwarded to the model,
     * but you might not want to display it in the action bar
     *
     * @return $this
     */
    public function setHidden()
    {
        $this->addExtraClass("d-none");

        return $this;
    }

    /**
     * Get the value of noAjax
     * @return boolean
     */
    public function getNoAjax()
    {
        return $this->noAjax;
    }

    /**
     * Set the value of noAjax
     *
     * @param boolean $noAjax
     * @return $this
     */
    public function setNoAjax($noAjax)
    {
        $this->noAjax = $noAjax;

        return $this;
    }
}

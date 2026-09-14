<?php

namespace App;

use Illuminate\Support\HtmlString;

class SweetAlert
{
    protected array $params = [];
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        $this->timer(2);
    }

    protected function text(string $text)
    {
        $this->params['text'] = $text;
        return $this;
    }

    protected function icon(string $icon)
    {
        $this->params['icon'] = $icon;
        return $this;
    }

    public function html(?HtmlString $html = null)
    {
        if (! $html) {
            $html = new HtmlString($this->params['text']);
        }
        $this->params['html'] = $html->toHtml();
        unset($this->params['text']);
        return $this;
    }

    public function success(string $text)
    {
        return $this->text($text)->icon('success');
    }

    public function question(string $text)
    {
        $this->text($text)->icon('question');
        $this->noTimer();
        $this->params['showCancelButton'] = true;
        return $this;
    }

    public function mergeParams(array $params)
    {
        $this->params = array_merge($params, $this->params);
        return $this;
    }

    public function info(string $text)
    {
        return $this->text($text)->icon('info');
    }
    
    public function error(string $text)
    {
        return $this->text($text)->icon('error');
    }

    public function warning(string $text)
    {
        return $this->text($text)->icon('warning');
    }

    public function timer(int $seconds)
    {
        if ($seconds < 1) {
            unset($this->params['timer']);
            unset($this->params['timerProgressBar']);
            $this->params['showConfirmButton'] = true;
            return $this;
        }
        $this->params['showConfirmButton'] = false;
        $this->params['timer'] = $seconds * 1000;
        $this->params['timerProgressBar'] = true;
        return $this;
    }

    public function toast()
    {
        $this->params['toast'] = true;
        $this->params['position'] = 'bottom-end';
        return $this;
    }

    public function title(string $title)
    {
        $this->params['title'] = $title;
        return $this;
    }

    public function noTimer()
    {   
        return $this->timer(0);
    }

    public function getParams()
    {
        return $this->params;
    }
}

<?php
namespace models;

class AffectiveTrait extends \Model
{
    protected string $table = 'affective_traits';

    public function active(): array
    {
        return $this->all('is_active = 1');
    }
}

<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\form;

/** A SimpleForm button icon, expressed as an empty value, resource-pack path, or HTTP(S) URL. */
final class ButtonIcon{

	public const NONE = -1;
	public const PATH = 0;
	public const URL = 1;

	private function __construct(private string $value){}

	public static function fromString(string $value) : self{
		return new self(trim($value));
	}

	public function isEmpty() : bool{
		return $this->value === "";
	}

	public function formApiType() : int{
		if($this->isEmpty()){
			return self::NONE;
		}
		return preg_match('#^https?://#i', $this->value) === 1 ? self::URL : self::PATH;
	}

	public function data() : string{
		return $this->value;
	}

	/** @return array{type: "path"|"url", data: string}|null */
	public function toFormImage() : ?array{
		if($this->isEmpty()){
			return null;
		}
		return [
			"type" => $this->formApiType() === self::URL ? "url" : "path",
			"data" => $this->value
		];
	}
}

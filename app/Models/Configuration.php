<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Configuration extends Model
{
  protected $fillable = ['jwt', 'usta_session_cookie'];

  /**
   * Accept the cookie as pasted from the browser: drop a leading "Cookie:" and line breaks.
   */
  public function setUstaSessionCookieAttribute(?string $value): void
  {
      $value = trim(preg_replace('/\s*[\r\n]+\s*/', ' ', (string) $value));
      $value = preg_replace('/^cookie:\s*/i', '', $value);

      $this->attributes['usta_session_cookie'] = $value === '' ? null : $value;
  }
}

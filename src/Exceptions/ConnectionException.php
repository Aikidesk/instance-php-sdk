<?php
namespace Aikidesk\SDK\Instance\Exceptions;

/**
 * No answer came: a timeout, or no connection. The request may have arrived all the same.
 */
class ConnectionException extends InternalServerErrorException
{
}

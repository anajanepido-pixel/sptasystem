<?php

//global variable
$page['page'] = 'Officer';
$page['subpage'] = isset($_GET['subpage']) ? $_GET['subpage'] : 'dashboard';

if (isset($_GET['function'])) {
    new ActiveOfficer($page);
} else {
    new Officer($page);
}



//the default class
class Officer
{
    //encapsulatio
    private $page = '';
    private $subpage = '';

    //constructor
    function __construct($page)
    {
        $this->page = $page['page']; //assigned the property value
        $this->subpage = $page['subpage']; //assigned the property value

        //run the method/behaviour
        $this->{$page['subpage']}();
    }

    function dashboard()
    {
        include '../views/officer.php';
    }
    function students()
    {
        include '../views/officer.php';
    }
    function payments()
    {
        include '../views/officer.php';
    }
    function reports()
    {
        include '../views/officer.php';
    }
}

class ActiveOfficer
{

    private $page = '';
    private $subpage = '';
    protected $contactModel = '';

    //constructor
    function __construct($page)
    {
        $this->page = $page['page']; //assigned the property value
        $this->subpage = $page['subpage']; //assigned the property value

        //$this->contactModel = new contactModel(); //instance/object

        //run the method/behaviour
        $this->{$_GET['function']}();
    }
}

<?php

namespace Concrete\Controller\SinglePage;

use Concrete\Core\Entity\File\Version;
use Concrete\Core\Http\Response;
use Concrete\Core\Http\ResponseFactory;
use Concrete\Core\Page\Controller\PageController;
use Concrete\Core\Page\Page;
use Concrete\Core\Permission\Checker;
use Concrete\Core\Entity\File\File as FileEntity;
use Concrete\Core\File\File;
use Concrete\Core\Routing\RedirectResponse;
use League\Flysystem\FileNotFoundException;
use Exception;

class DownloadFile extends PageController
{
    protected $force = 0;
    /** @var ResponseFactory */
    protected $responseFactory;

    public function on_start()
    {
        parent::on_start();

        $this->responseFactory = $this->app->make(ResponseFactory::class);
    }

    /**
     * Skip starting the blocks of this page and of its global areas when the action is valid.
     * Blocks that are displayed are started when they are rendered.
     *
     * @return bool|\Symfony\Component\HttpFoundation\Response
     *
     * @see \Concrete\Core\Page\Controller\PageController::validateRequest()
     */
    public function validateRequest()
    {
        if ($this->isValidControllerTask($this->action, $this->parameters)) {
            $this->requestValidated = true;

            return true;
        }

        return parent::validateRequest();
    }

    /**
     * @param int $fID File ID
     * @param null|int $rcID
     * @noinspection PhpDocMissingReturnTagInspection
     * @noinspection PhpInconsistentReturnPointsInspection
     */
    public function view($fID = 0, $rcID = null)
    {
        $fUUID = null;

        if (is_string($fID) && uuid_is_valid($fID)) {
            $fUUID = $fID;
            $file = File::getByUUID($fID);
            if ($file instanceof FileEntity) {
                $fID = $file->getFileID();
            } else {
                $fID = null;
            }
        }

        $this->set('fID', $fID); // ensure $fID is set to something for invalid requests

        // get the file
        if ($this->app->make('helper/validation/numbers')->integer($fID, 1)) {
            $file = File::getByID($fID);

            if ($file instanceof FileEntity && $file->getFileID() > 0) {
                $rcID = (int) $rcID;
                $rc = null;

                if ($rcID > 0) {
                    $rc = Page::getByID($rcID, 'ACTIVE');

                    if ($rc instanceof Page && !$rc->isError()) {
                        $permissionChecker = new Checker($rc);
                        $responseObject = $permissionChecker->getResponseObject();

                        try {
                            if ($responseObject->validate("view_page")) {
                                $this->set('rc', $rc);
                            }
                        } catch (Exception $err) {
                            // Do Nothing
                        }
                    }
                }

                $rcID = is_object($rc) ? $rc->getCollectionID() : null;

                $permissionChecker = new Checker($file);
                $responseObject = $permissionChecker->getResponseObject();

                try {
                    if (!$responseObject->validate("view_file")) {
                        return false;
                    }
                } catch (Exception $err) {
                    return false;
                }

                if ($file->hasFileUUID() && $file->getFileUUID() !== $fUUID) {
                    // the given uuid is invalid
                    return false;
                }

                // if file password is blank, download
                if (!$file->getPassword()) {
                    if ($this->force) {
                        return $this->force_download($file, $rcID);
                    } else {
                        return $this->download($file, $rcID);
                    }
                }

                $approvedVersion = $file->getApprovedVersion();

                if ($approvedVersion instanceof Version) {
                    // otherwise show the form
                    $this->set('force', $this->force);
                    $this->set('rcID', $rcID);
                    $this->set('filename', $approvedVersion->getFilename());

                    try {
                        $this->set('filesize', $approvedVersion->getFileResource()->getSize());
                    } catch (FileNotFoundException $e) {
                        $this->set('filesize', 0);
                    }
                }
            }
        }
    }

    /**
     * @param int $fID File ID
     * @param null|int $rcID
     * @noinspection PhpDocMissingReturnTagInspection
     */
    public function force($fID = 0, $rcID = null)
    {
        $this->force = true;

        return $this->view($fID, $rcID);
    }

    /**
     * @param int $fID File ID
     * @return bool
     * @noinspection PhpInconsistentReturnPointsInspection
     */
    public function view_inline($fID = 0)
    {
        $fUUID = null;

        if (is_string($fID) && uuid_is_valid($fID)) {
            $fUUID = $fID;
            $file = File::getByUUID($fID);
            if ($file instanceof FileEntity) {
                $fID = $file->getFileID();
            } else {
                $fID = null;
            }
        }

        $this->set('fID', $fID); // ensure $fID is set to something for invalid requests

        if ($this->app->make('helper/validation/numbers')->integer($fID, 1)) {
            $file = File::getByID($fID);

            $permissionChecker = new Checker($file);
            $responseObject = $permissionChecker->getResponseObject();

            try {
                if (!is_object($responseObject) || !$responseObject->validate("view_file")) {
                    return false;
                }
            } catch (Exception $err) {
                return false;
            }

            if ($file->hasFileUUID() && $file->getFileUUID() !== $fUUID) {
                // the given uuid is invalid
                return false;
            }

            if ($file->getPassword()) {
                return false;
            }

            $approvedVersion = $file->getApprovedVersion();

            if ($approvedVersion instanceof Version) {
                $mimeType = $approvedVersion->getMimeType();
                if (is_string($mimeType) &&
                    (
                        $mimeType === "text/plain" || $mimeType === "application/pdf" ||
                        (strpos($mimeType, "/") > 0 && in_array(explode("/", $mimeType)[0], ["image", "video"]))
                    )
                ) {
                    header("Content-type: $mimeType");
                    echo $approvedVersion->getFileContents();
                    $this->app->shutdown();
                }
            }
        }
    }

    /**
     * @param int $fID File ID
     * @return RedirectResponse|false|\Symfony\Component\HttpFoundation\Response|void
     */
    public function submit_password($fID = 0)
    {
        $fUUID = null;

        if (is_string($fID) && uuid_is_valid($fID)) {
            $fUUID = $fID;
            $file = File::getByUUID($fID);
            if ($file instanceof FileEntity) {
                $fID = $file->getFileID();
            } else {
                $fID  = null;
            }
        }

        $this->set('fID', $fID); // ensure $fID is set to something for invalid requests

        if ($this->app->make('helper/validation/numbers')->integer($fID, 1)) {
            $f = File::getByID($fID);

            if (!$f instanceof FileEntity) {
                return false;
            }

            if ($f->hasFileUUID() && $f->getFileUUID() !== $fUUID) {
                // the given uuid is invalid
                return false;
            }

            $rcID = $this->post('rcID');

            if ($f->getPassword() === $this->post('password')) {
                $checker = new Checker($f);
                if ($checker->canViewFile()) {
                    if ($this->post('force')) {
                        return $this->force_download($f);
                    } else {
                        return $this->download($f);
                    }
                } else {
                    $this->set('error', t("You do not have permission to access this file."));
                }
            } else {
                $this->set('error', t("Password incorrect. Please try again."));
            }

            $this->set('force', ($this->post('force') ? 1 : 0));

            if ($fUUID !== null) {
                $this->view($fUUID, $rcID);
            } else {
                $this->view($fID, $rcID);
            }
        }
    }

    /**
     * @param FileEntity $file
     * @param null|int $rcID
     * @return RedirectResponse|\Symfony\Component\HttpFoundation\Response|void
     */
    protected function download(FileEntity $file, $rcID = null)
    {
        $file->trackDownload($rcID);
        $fsl = $file->getFileStorageLocationObject();
        $configuration = $fsl->getConfigurationObject();
        $fv = $file->getVersion();

        if ($configuration->hasPublicURL()) {
            return $this->responseFactory->redirect($fv->getURL(), Response::HTTP_TEMPORARY_REDIRECT)->send();
        } else {
            /** @noinspection PhpDeprecationInspection */
            return $fv->buildNonpublicURLDownloadResponse();
        }
    }

    /**
     * Forces the download of a file and shuts down.
     * Returns null if approved version wasn't found.
     *
     * @param FileEntity $file
     * @param null|int $rcID
     * @noinspection PhpInconsistentReturnPointsInspection
     */
    protected function force_download(FileEntity $file, $rcID = null)
    {
        $file->trackDownload($rcID);

        $approvedVersion = $file->getApprovedVersion();

        if ($approvedVersion instanceof Version) {
            /** @noinspection PhpDeprecationInspection */
            return $approvedVersion->buildForceDownloadResponse();
        }
    }
}
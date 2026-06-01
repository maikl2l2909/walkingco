import React, {useCallback} from 'react';
import {
  Banner,
  Button,
  Caption, Card,
  DropZone,
  Spinner,
  Stack,
  Thumbnail
} from "@shopify/polaris";

function UploadFile({files, title, setFiles, onUpload, uploadMessage, handleUploadMessage, bannerType, loader, forImages = false}) {
  const handleDropZoneDrop = useCallback(
    (_dropFiles, acceptedFiles, _rejectedFiles) => setFiles(files => [...files, ...acceptedFiles]),
    []
  );

  const types = forImages ? "image/gif,image/jpeg,image/png" : "text/csv,text/plain";
  const dropZoneArea = !forImages ? <DropZone.FileUpload/> : null;
  const fileUpload = !files.length && dropZoneArea;
  const uploadedFiles = files.length > 0 && (
    <div className="upload-info-block">
      {loader ? <span className="loader"><Spinner size="large" color="teal"/></span> : null}
        <Stack vertical>
          {files.map((file, index) => (

            <Stack alignment="center" key={index}>
              <Thumbnail
                size="small"
                alt={file.name}
                source="https://cdn.shopify.com/s/files/1/0757/9955/files/New_Post.png?12678548500147524304"
              />
              <div>
                <div>
                  {file.name} <Caption>{file.size} bytes</Caption>
                </div>
                <div className="upload-btn">
                  <Button primary onClick={onUpload}>Upload file</Button>
                </div>
              </div>
            </Stack>
          ))}
        </Stack>
    </div>
  );

  const dropArea = (<DropZone
                    onDrop={handleDropZoneDrop}
                    allowMultiple={forImages}
                    accept={types}
                  >
                    {forImages && loader ? <span className="loader"><Spinner size="large" color="teal"/></span> : null}
                    {!forImages ? uploadedFiles : <p className="dropzone-label">Add image<br/> or drop to upload</p>}
                    {fileUpload}
                  </DropZone>);

  return (
    forImages ?
        <div className="upload-content-block">
          { uploadMessage ? <Banner
              title={uploadMessage}
              status={bannerType}
              onDismiss={() => {
                handleUploadMessage('');
              }}
            /> :
              <div className="image-download-area">{dropArea}</div>
          }
        </div> :
        <Card>
          <Card.Section title={title} />
          <Card.Section>
            <div className="upload-content-block">
              { uploadMessage ? <Banner
                  title={uploadMessage}
                  status={bannerType}
                  onDismiss={() => {
                    handleUploadMessage('');
                  }}
                /> :
                  dropArea }
            </div>
          </Card.Section>
        </Card>
  );
}

export default UploadFile;
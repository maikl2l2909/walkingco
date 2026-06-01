import React from "react";
import * as PropTypes from "prop-types";
import {Button, DropZone, Stack, Thumbnail, Caption} from "@shopify/polaris";

const CsvBuilder = ({
                      file,
                      onFileUpload,
                      applyFilter,
                    }) => {

  const fileUpload = !file && <DropZone.FileUpload/>;
  const uploadedFile = file && (
    <Stack>
      <Thumbnail
        size="large"
        alt={file.name}
        source={'https://cdn.shopify.com/s/files/1/0757/9955/files/New_Post.png?12678548500147524304'}
      />
      <div>
        {file.name} <Caption>{file.size} bytes</Caption>
      </div>
    </Stack>
  );

  return (
    <React.Fragment>
      <DropZone onDrop={onFileUpload}>
        {uploadedFile}
        {fileUpload}
      </DropZone>
      <hr/>
      <Button onClick={applyFilter}>Run Query</Button>
    </React.Fragment>
  );
};

CsvBuilder.propTypes = {
  file: PropTypes.any,
  applyFilter: PropTypes.func.isRequired,
  onFileUpload: PropTypes.func.isRequired,
};

export default CsvBuilder;
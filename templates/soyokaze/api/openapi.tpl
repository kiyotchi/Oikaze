<?php
// @generated Oikaze — safe to regenerate
# @generated Oikaze — OpenAPI 3.1 spec for %MODEL%
openapi: "3.1.0"
info:
    title: %SINGULAR% API
    version: "1.0"
paths:
    %BASE%/%PLURAL%:
        get:
            operationId: list%SINGULAR%
            summary: List %PLURAL%
            parameters:
                - name: page
                  in: query
                  schema: { type: integer, default: 1 }
                - name: per-page
                  in: query
                  schema: { type: integer, default: 20 }
            responses:
                "200":
                    description: paged list
                    content:
                        application/json:
                            schema:
                                type: object
                                properties:
                                    items:
                                        type: array
                                        items: { $ref: '#/components/schemas/%SINGULAR%' }
                                    _meta:
                                        type: object
        post:
            operationId: create%SINGULAR%
            summary: Create a %SINGULAR%
            requestBody:
                content:
                    application/json:
                        schema: { $ref: '#/components/schemas/%SINGULAR%' }
            responses:
                "201": { description: created }
                "422": { description: validation error }
    %BASE%/%PLURAL%/{id}:
        get:
            operationId: view%SINGULAR%
            summary: Fetch one %SINGULAR%
            parameters:
                - name: id
                  in: path
                  required: true
                  schema: { type: integer }
            responses:
                "200": { description: found }
                "404": { description: not found }
        put:
            operationId: update%SINGULAR%
            summary: Update a %SINGULAR%
            parameters:
                - name: id
                  in: path
                  required: true
                  schema: { type: integer }
            requestBody:
                content:
                    application/json:
                        schema: { $ref: '#/components/schemas/%SINGULAR%' }
            responses:
                "200": { description: updated }
                "422": { description: validation error }
        delete:
            operationId: delete%SINGULAR%
            summary: Delete a %SINGULAR%
            parameters:
                - name: id
                  in: path
                  required: true
                  schema: { type: integer }
            responses:
                "204": { description: deleted }
components:
    schemas:
        %SINGULAR%:
            type: object
            required: [%REQUIRED%]
            properties:
%PROPS%
